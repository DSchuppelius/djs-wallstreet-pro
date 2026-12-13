/*
 * Werkzeuge fuer KI-Agenten im Browser (WebMCP). Geladen nur, wo der Browser sie annimmt
 * (functions/theme/agent_discovery.php). Name, Beschreibung und Eingaben kommen aus
 * functions/theme/agent-tools.json ueber window.djsAgent - hier steht nur, was ein Werkzeug tut.
 * Alle Werkzeuge lesen bloss und bleiben auf der Seite.
 */
(function () {
    "use strict";

    var context = document.modelContext || navigator.modelContext;
    var config = window.djsAgent;
    if (!context || typeof context.registerTool !== "function" || !config || !config.tools) {
        return;
    }

    function limitOf(input) {
        var limit = parseInt(input && input.limit, 10);
        return limit >= 1 && limit <= 20 ? limit : 10;
    }

    function queryOf(input) {
        return String((input && input.query) || "").trim().slice(0, 200);
    }

    function get(url, signal, asText) {
        return fetch(url, { credentials: "omit", signal: signal, headers: { Accept: asText ? "text/plain" : "application/json" } }).then(function (response) {
            if (!response.ok) {
                throw new Error("The website answered with status " + response.status + ".");
            }
            return asText ? response.text() : response.json();
        });
    }

    // Titel kommen von WordPress mit HTML-Kuerzeln (&#8211;)
    function plain(html) {
        return String(new DOMParser().parseFromString(String(html || ""), "text/html").documentElement.textContent || "").trim();
    }

    function withQuery(url, params) {
        var address = new URL(url, location.href);
        Object.keys(params).forEach(function (key) {
            address.searchParams.set(key, params[key]);
        });
        return address.toString();
    }

    // Der Katalog aendert sich selten: je Seitenaufruf einmal holen
    var catalog = null;

    var actions = {
        find_content: function (tool, input, signal) {
            var query = queryOf(input);
            if (!query) {
                return Promise.resolve({ results: [], note: "No search terms given." });
            }
            return get(withQuery(tool.url, { search: query, per_page: limitOf(input), _fields: "title,url,subtype" }), signal).then(function (items) {
                return {
                    results: (Array.isArray(items) ? items : []).map(function (item) {
                        return { title: plain(item.title), url: String(item.url || ""), kind: String(item.subtype || "") };
                    }),
                };
            });
        },

        find_tool: function (tool, input, signal) {
            var words = queryOf(input).toLowerCase().split(/\s+/).filter(Boolean);
            if (!words.length) {
                return Promise.resolve({ results: [], note: "No search terms given." });
            }
            catalog = catalog || get(tool.url, signal);
            return catalog.then(function (items) {
                var hits = [];
                (Array.isArray(items) ? items : []).forEach(function (item) {
                    var title = String(item.t || "").toLowerCase();
                    var rest = [item.d, item.w, item.a, item.s].join(" ").toLowerCase();
                    var score = 0;
                    for (var i = 0; i < words.length; i++) {
                        if (title.indexOf(words[i]) !== -1) {
                            score += 3;
                        } else if (rest.indexOf(words[i]) !== -1) {
                            score += 1;
                        } else {
                            return;
                        }
                    }
                    hits.push({ score: score, item: item });
                });
                hits.sort(function (a, b) {
                    return b.score - a.score;
                });
                return {
                    results: hits.slice(0, limitOf(input)).map(function (hit) {
                        var item = hit.item;
                        return {
                            title: String(item.t || ""),
                            description: String(item.d || ""),
                            area: [item.a, item.s].filter(Boolean).join(" / "),
                            kind: item.k ? "table" : "calculator",
                            url: String(item.u || ""),
                        };
                    }),
                };
            }, function (error) {
                catalog = null;
                throw error;
            });
        },

        get_site_overview: function (tool, input, signal) {
            return get(tool.url, signal, true);
        },
    };

    Object.keys(config.tools).forEach(function (name) {
        var tool = config.tools[name];
        var action = actions[name];
        if (!action || !tool || !tool.url) {
            return;
        }
        try {
            var registered = context.registerTool({
                name: name,
                description: tool.description,
                inputSchema: tool.inputSchema,
                annotations: { readOnlyHint: true },
                execute: function (input, options) {
                    return action(tool, input || {}, options && options.signal);
                },
            });
            if (registered && typeof registered.catch === "function") {
                registered.catch(function () {});
            }
        } catch (error) {
            // Ein Browser mit anderem Stand der Schnittstelle: die Seite laeuft ohne das Werkzeug weiter
        }
    });
})();
