FROM tarantool/tarantool:3.6.4

RUN apt-get update -o Dir::Etc::sourcelist=sources.list.d/tarantool.list -o Dir::Etc::sourceparts=- \
    && apt-get install -y --no-install-recommends tarantool-http=1:1.9.1.0-1 \
    && rm -rf /var/lib/apt/lists/*

COPY app.lua /opt/tarantool/app.lua
HEALTHCHECK NONE
CMD ["tarantool", "app.lua"]
