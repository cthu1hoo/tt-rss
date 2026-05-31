// @ts-check

/* global UtilityApp, __default_dark_theme, __default_light_theme */

/* TODO: this should probably be something like night_mode.js since it does nothing specific to utility scripts */

window.addEventListener("load", function() {
    const UtilityJS = {
        light_theme_css: "",
        dark_theme_css: "",
        apply_night_mode: function (is_night, style) {
            console.log("night mode changed to", is_night);

            const theme_css = is_night ? UtilityJS.dark_theme_css : UtilityJS.light_theme_css;
            style.textContent = theme_css;
        },
        setup_night_mode: async function() {
            const mql = window.matchMedia('(prefers-color-scheme: dark)');
            const ts = new Date().getTime();

            const style = document.createElement("style");
            style.type = "text/css";

            // those two may not be defined on all utility pages
            const dark_theme = typeof __default_dark_theme != 'undefined' ? __default_dark_theme : 'themes/night.css';
            const light_theme = typeof __default_light_theme != 'undefined' ? __default_light_theme : 'themes/light.css';

            const dark_resp = await fetch(dark_theme + "?" + ts);

            if (!dark_resp.ok) {
                alert("Fatal error while fetching application stylesheet: " + dark_resp.url);
                return;
            }

            const light_resp = await fetch(light_theme + "?" + ts);

            if (!light_resp.ok) {
                alert("Fatal error while fetching application stylesheet: " + light_resp.url);
                return;
            }

            console.log(dark_resp, light_resp);

            UtilityJS.dark_theme_css = await dark_resp.text();
            UtilityJS.light_theme_css = await light_resp.text();

            try {
                mql.addEventListener("change", () => {
                    UtilityJS.apply_night_mode(mql.matches, style);
                });
            } catch (e) {
                console.warn("exception while trying to set MQL event listener");
            }

            this.apply_night_mode(mql.matches, style);

            document.querySelector("head").appendChild(style);
            document.querySelector("body").removeClassName("css_loading");

            if (typeof UtilityApp != "undefined")
                UtilityApp.init();
        }
    };

    UtilityJS.setup_night_mode();
});
