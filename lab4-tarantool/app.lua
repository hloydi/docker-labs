local fiber = require('fiber')
local client = require('http.client').new()
local http = require('http.server')
local log = require('log')

local refresh_interval = tonumber(os.getenv('CACHE_INTERVAL') or '300')
assert(refresh_interval and refresh_interval > 0, 'CACHE_INTERVAL must be positive')
local page_path = '/'

box.cfg{}

local cache = box.schema.space.create('page_cache', {
    if_not_exists = true,
    temporary = true,
    format = {
        { name = 'path', type = 'string' },
        { name = 'body', type = 'string' },
        { name = 'content_type', type = 'string' },
        { name = 'updated_at', type = 'string' },
    },
})
cache:create_index('primary', {
    if_not_exists = true,
    parts = { { field = 'path' } },
})

local function refresh_cache()
    while true do
        local response = client:get('http://nginx/', { timeout = 5 })
        if response.status == 200 then
            local updated_at = os.date('!%Y-%m-%dT%H:%M:%SZ')
            local content_type = response.headers['content-type'] or 'text/html'
            cache:replace({ page_path, response.body or '', content_type, updated_at })
            log.info('Cache updated: %s', updated_at)
        else
            log.warn('Could not update cache: HTTP %d', response.status)
        end

        -- До первого успешного ответа Nginx повторяем попытку быстрее.
        local delay = cache:get({ page_path }) and refresh_interval or 2
        fiber.sleep(delay)
    end
end

local function serve_page()
    local page = cache:get({ page_path })
    if page == nil then
        return { status = 503, body = 'Cache is warming up' }
    end

    return {
        status = 200,
        headers = {
            ['content-type'] = page.content_type,
            ['cache-control'] = 'no-store',
            ['x-cache-updated-at'] = page.updated_at,
        },
        body = page.body,
    }
end

local server = http.new('0.0.0.0', 8080)
server:route({ path = page_path, method = 'GET' }, serve_page)
server:start()
fiber.create(refresh_cache)
