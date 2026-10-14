// @ts-check

'use strict'

/* eslint-disable-next-line no-unused-vars */
class Article {
    static _scroll_reset_timeout = false;

    /**
     * @param {number} score
     */
    static getScoreClass(score) {
        if (score > 500) {
            return "score-high";
        } else if (score > 0) {
            return "score-half-high";
        } else if (score < -100) {
            return "score-low";
        } else if (score < 0) {
            return "score-half-low";
        } else {
            return "score-neutral";
        }
    }

    /**
     * @param {number} score
     */
    static getScorePic(score) {
        if (score > 500) {
            return "trending_up";
        } else if (score > 0) {
            return "trending_up";
        } else if (score < 0) {
            return "trending_down";
        } else {
            return "trending_neutral";
        }
    }

    static selectionSetScore() {
        const ids = Headlines.getSelected();

        if (ids.length > 0) {
            const score = parseInt(prompt(__("Please enter new score for selected articles:")));

            if (!isNaN(score)) {
                ids.forEach((id) => {
                    const row = App.byId(`RROW-${id}`);

                    if (row) {
                        row.setAttribute("data-score", String(score));

                        const pic = row.querySelector(".icon-score");

                        pic.innerHTML = this.getScorePic(score);
                        pic.setAttribute("title", String(score));

                        ["score-low", "score-high", "score-half-low", "score-half-high", "score-neutral"]
                            .forEach(function(scl) {
                                if (row.hasClassName(scl))
                                    row.removeClassName(scl);
                            });

                        row.addClassName(this.getScoreClass(score));
                    }
                });
            }

        } else {
            alert(__("No articles selected."));
        }
    }

    /**
     * @param {number} id
     * @param {HTMLImageElement} pic score picture element (caller)
     */
    static setScore(id, pic) {
        const row = App.byId(`RROW-${id}`);

        if (row) {
            const score_old = row.getAttribute("data-score");
            const score = parseInt(prompt(__("Please enter new score for this article:"), score_old));

            if (!isNaN(score)) {
                row.setAttribute("data-score", String(score));

                pic.innerHTML = this.getScorePic(score);
                pic.setAttribute("title", String(score));

                ["score-low", "score-high", "score-half-low", "score-half-high", "score-neutral"]
                    .forEach(function(scl) {
                        if (row.hasClassName(scl))
                            row.removeClassName(scl);
                    });

                row.addClassName(this.getScoreClass(score));
            }
        }
    }

    /**
     * @param {string} url
     */
    static popupOpenUrl(url) {
        const w = window.open("");

        w.opener = null;
        w.location = url;
    }

    /**
     * @param {number} id
     */
    static cdmToggleGridSpan(id) {
        const row = App.byId(`RROW-${id}`);

        if (row) {
            row.toggleClassName('grid-span-row');

            this.setActive(id);
            this.cdmMoveToId(id);
        }
    }

    static cdmUnsetActive(event) {
        const row = App.byId(`RROW-${this.getActive()}`);

        if (row) {
            row.removeClassName("active");

            if (event)
                event.stopPropagation();

            return false;
        }
    }

    static close() {
        if (dijit.byId("content-insert"))
            dijit.byId("headlines-wrap-inner").removeChild(
                dijit.byId("content-insert"));

        this.setActive(0);
    }

    /**
     * @param {number} id
     */
    static displayUrl(id) {
        const hl = Headlines.objectById(id);

        if (hl.link)
            prompt(__("Article URL:"), hl.link);
        else
            alert(__("No URL could be displayed for this article."));
    }

    /**
     * @param {number} id
     */
    static openInNewWindow(id) {
        App.postOpenWindow("backend.php",
            { "op": "Article", "method": "redirect", "id": id, "csrf_token": App.getInitParam("csrf_token")});

        Headlines.toggleUnread(id, 0);
    }

    /**
     * @param {number} id
     * @param {string} note
     */
    static renderNote(id, note) {
        return `<div class="article-note" data-note-for="${id}" style="display : ${note ? "" : "none"}">
                ${App.FormFields.icon('note')} <div onclick class='body'>${note ? App.escapeHtml(note) : ""}</div>
            </div>`;
    }

    /**
     * @param {number} id
     * @param {string[]} tags
     */
    static renderTags(id, tags) {
        return `<span class="tags" title="${App.escapeHtml(tags.join(", "))}" data-tags-for="${id}">
            ${tags.length > 0 ? tags.map((tag) => `
                <a href="#" data-tag="${App.escapeHtml(tag.trim())}" class="tag">${App.escapeHtml(tag)}</a>`
            ).join(", ") : `${__("no tags")}`}</span>`;
    }

    /**
     * Label colors are stored verbatim (no server-side validation), so they
     * must not be emitted into an attribute unvalidated. Anything that is not
     * a plain hex color is dropped, falling back to theme defaults.
     *
     * @param {string | number | null} color
     * @returns {string} sanitized color value or empty string
     */
    static safeLabelColor(color) {
        return (/^#[0-9a-fA-F]{3,8}$/).test(String(color ?? "")) ? String(color) : "";
    }

    /**
     * @param {number} id
     * @param {(string | number | null)[][]} labels [id, caption, fg_color, bg_color] tuples
     */
    static renderLabels(id, labels) {
        return `<span class="labels" data-labels-for="${id}">
            ${labels.map((label) => `
                <a href="#" class="label" data-label-id="${App.escapeHtml(label[0])}"
                    style="color : ${Article.safeLabelColor(label[2])}; background-color : ${Article.safeLabelColor(label[3])}">
                        ${App.escapeHtml(label[1])}
                </a>`
            ).join("")}
        </span>`;
    }

    /**
     * @param {Enclosures} enclosures
     */
    static renderEnclosures(enclosures) {
        return `
                ${enclosures.formatted}
                ${enclosures.can_inline ?
                    `<div class='attachments-inline'>
                        ${enclosures.entries.map((enc) => {
                            if (!enclosures.inline_text_only) {
                                if (enc.content_type && enc.content_type.indexOf("image/") != -1) {
                                    if (enc.collapse) {
                                        return `<p>
                                            <details>
                                                <summary>
                                                    <a target="_blank" href="${App.escapeHtml(enc.content_url)}"
                                                        title="${App.escapeHtml(enc.content_url)}"
                                                        rel="noopener noreferrer">${App.escapeHtml(enc.title ? enc.title : enc.content_url)}</a>
                                                </summary>
                                                <img loading="lazy"
                                                    width="${enc.width ? enc.width : ''}"
                                                    height="${enc.height ? enc.height : ''}"
                                                    src="${App.escapeHtml(enc.content_url)}"
                                                    title="${App.escapeHtml(enc.title ? enc.title : enc.content_url)}"/>
                                            </details>
                                        </p>`;
                                    } else {
                                        return `<p>
                                            <img loading="lazy"
                                                width="${enc.width ? enc.width : ''}"
                                                height="${enc.height ? enc.height : ''}"
                                                src="${App.escapeHtml(enc.content_url)}"
                                                title="${App.escapeHtml(enc.title ? enc.title : enc.content_url)}"/>
                                        </p>`
                                    }
                                } else if (enc.content_type && enc.content_type.indexOf("audio/") != -1 && App.audioCanPlay(enc.content_type)) {
                                    return `<p class='inline-player' title="${App.escapeHtml(enc.content_url)}">
                                        <audio preload="none" controls="controls">
                                            <source type="${App.escapeHtml(enc.content_type)}" src="${App.escapeHtml(enc.content_url)}"/>
                                        </audio>
                                    </p>
                                    `;
                                } else {
                                    return `<p>
                                        <a target="_blank" href="${App.escapeHtml(enc.content_url)}"
                                            title="${App.escapeHtml(enc.content_url)}"
                                            rel="noopener noreferrer">${App.escapeHtml(enc.title ? enc.title : enc.content_url)}</a>
                                        </p>`
                                }
                            } else {
                                return `<p>
                                    <a target="_blank" href="${App.escapeHtml(enc.content_url)}"
                                        title="${App.escapeHtml(enc.content_url)}"
                                        rel="noopener noreferrer">${App.escapeHtml(enc.title ? enc.title : enc.content_url)}</a>
                                    </p>`
                            }
                        }).join("")}
                    </div>` : ''}
            ${enclosures.entries.length > 0 ?
                `<div class="attachments" dojoType="fox.form.DropDownButton">
                    <span>${__('Attachments')}</span>
                    <div dojoType="dijit.Menu" style="display: none">
                    ${enclosures.entries.map((enc) => `
                            <div data-attachment-url="${App.escapeHtml(enc.content_url)}"
                                title="${App.escapeHtml(enc.title ? enc.title : enc.content_url)}" dojoType="dijit.MenuItem">
                                    ${App.escapeHtml(enc.title ? enc.title : enc.filename)}
                            </div>
                        `).join("")}
                    </div>
                </div>` : ''}
            `
    }

    /**
     * @param {string} article article html
     */
    static render(article) {
        App.cleanupMemory("content-insert");

        dijit.byId("headlines-wrap-inner").addChild(
            dijit.byId("content-insert"));

        const c = dijit.byId("content-insert");

        try {
            c.domNode.scrollTop = 0;
        } catch (e) {
        }

        c.attr('content', article);
        PluginHost.run(PluginHost.HOOK_ARTICLE_RENDERED, c.domNode);

        //Headlines.correctHeadlinesOffset(Article.getActive());

        try {
            c.focus();
        } catch (e) {
        }
    }

    /**
     * @param {Headline} hl
     */
    static formatComments(hl) {
        let comments = "";

        if (hl.comments || hl.num_comments > 0) {
            let comments_msg = __("comments");

            if (hl.num_comments > 0) {
                comments_msg = hl.num_comments + " " + ngettext("comment", "comments", hl.num_comments)
            }

            comments = `<a target="_blank" rel="noopener noreferrer" href="${App.escapeHtml(hl.comments ? hl.comments : hl.link)}">(${comments_msg})</a>`;
        }

        return comments;
    }

    /**
     * @param {Element} row
     */
    static unpack(row) {
        if (row.getAttribute("data-is-packed") == "1") {
            console.log("unpacking: " + row.id);

            const container = row.querySelector(".content-inner");

            container.innerHTML = row.getAttribute("data-content").trim() + row.getAttribute("data-rendered-enclosures").trim();

            dojo.parser.parse(container);

            // blank content element might screw up onclick selection and keyboard moving
            if (container.textContent.length == 0)
                container.innerHTML += "&nbsp;";

            // in expandable mode, save content for later, so that we can pack unfocused rows back
            if (App.isCombinedMode() && App.byId("main").hasClassName("expandable"))
                row.setAttribute("data-content-original", row.getAttribute("data-content"));

            row.setAttribute("data-is-packed", "0");

            PluginHost.run(PluginHost.HOOK_ARTICLE_RENDERED_CDM, row);
        }
    }

    /**
     * @param {HTMLElement} row
     */
    static pack(row) {
        if (row.getAttribute("data-is-packed") != "1") {
            console.log("packing", row.id);
            row.setAttribute("data-is-packed", "1");

            const content_inner = row.querySelector(".content-inner");

            // missing in unexpanded mode
            if (content_inner)
                content_inner.innerHTML = `<div class="text-center text-muted">
                    ${__("Loading, please wait...")}
                </div>`
        }
    }

    /**
     * @param {number} id
     * @param {boolean} [no_expand]
     */
    static view(id, no_expand) {
        this.setActive(id);
        Headlines.scrollToArticleId(id);

        if (!no_expand) {
            const hl = Headlines.objectById(id);

            if (hl) {

                const comments = this.formatComments(hl);

                const article = `<div class="post post-${hl.id}" data-article-id="${hl.id}">
                    <div class="header">
                        <div class="row">
                            <div class="title"><a target="_blank" rel="noopener noreferrer"
                                title="${App.escapeHtml(hl.title)}"
                                href="${App.escapeHtml(hl.link)}">${App.escapeHtml(hl.title)}</a></div>
                            <div class="date">${App.escapeHtml(hl.updated_long)}</div>
                        </div>
                        <div class="row">
                            <div class="buttons left">${hl.buttons_left}</div>
                            <div class="comments">${comments}</div>
                            <div class="author">${App.escapeHtml(hl.author)}</div>
                            <i class="material-icons">label_outline</i>
                            ${this.renderTags(hl.id, hl.tags)}
                            &nbsp;<a title="${__("Edit tags for this article")}" href="#"
                                onclick="Article.editTags(${hl.id})">(+)</a>
                            <div class="buttons right">${hl.buttons}</div>
                        </div>
                    </div>
                    ${this.renderNote(hl.id, hl.note)}
                    <div class="content" lang="${hl.lang ? hl.lang : 'en'}">
                        ${hl.content}
                        ${this.renderEnclosures(hl.enclosures)}
                    </div>
                    </div>`;

                Headlines.toggleUnread(id, 0);
                this.render(article);
            }
        }

        return false;
    }

    /**
     * @param {HTMLElement} elem
     * @param {string} targetId
     */
    static autocompleteInject(elem, targetId) {
        const target = App.byId(targetId);

        if (!target)
            return;

        target.value = target.value.split(',')
            .slice(0, -1)
            .map((w) => w.trim())
            .concat([elem.innerText])
            .join(', ') + ', ';

        target.focus();
    }

    /**
     * @param {number} id
     */
    static editTags(id) {
        /** @type {EditTagsDialog} */
        const dialog = new fox.SingleUseDialog({
            title: __("Article tags"),
            content: `
                ${App.FormFields.hidden_tag("id", id.toString())}
                ${App.FormFields.hidden_tag("op", "Article")}
                ${App.FormFields.hidden_tag("method", "setArticleTags")}

                <header class='horizontal'>
                    ${__("Tags for this article (separated by commas):")}
                </header>

                <section>
                    <textarea dojoType='dijit.form.SimpleTextarea' rows='4' disabled='true'
                        id='tags_str' name='tags_str'>${__("Loading, please wait...")}</textarea>
                    <span id='tags_choices'></span>
                </section>

                <footer>
                    <button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
                        ${__('Save')}
                    </button>
                    <button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
                        ${__('Cancel')}
                    </button>
                </footer>
            `,
            execute: function () {
                if (this.validate()) {
                    Notify.progress("Saving article tags...", true);

                    xhr.json("backend.php", this.attr('value'), (data) => {
                        try {
                            Notify.close();
                            dialog.hide();

                            Headlines.onTagsUpdated(data);
                        } catch (e) {
                            App.Error.report(e);
                        }
                    });
                }
            },
        });

        const tmph = dojo.connect(dialog, 'onShow', function () {
            dojo.disconnect(tmph);

            xhr.json("backend.php", {op: "Article", method: "printArticleTags", id: id}, (reply) => {

                dijit.getEnclosingWidget(App.byId("tags_str"))
                    .attr('value', reply.tags.join(", "))
                    .attr('disabled', false);

                App.byId('tags_str').onkeyup = (e) => {
                    const last_tag = e.target.value.split(',').pop().trim();

                    xhr.json("backend.php", {op: 'Article', method: 'completeTags', search: last_tag}, (data) => {
                        App.byId("tags_choices").innerHTML = `${data.map((tag) =>
                            `<a href="#" onclick="Article.autocompleteInject(this, 'tags_str')">${App.escapeHtml(tag)}</a>` )
                                .join(', ')}`
                    });
                };
            });
        });

        dialog.show();

    }

    /**
     * @param {number} id
     * @param {{force_to_top?: boolean}} params
     */
    static cdmMoveToId(id, params = {}) {
        const force_to_top = params.force_to_top || false;

        const ctr = App.byId("headlines-frame");
        const row = App.byId(`RROW-${id}`);

        if (ctr && row) {
            const grid_gap = parseInt(window.getComputedStyle(ctr).gridGap) || 0;

            if (force_to_top || !App.Scrollable.fitsInContainer(row, ctr)) {
                ctr.scrollTop = row.offsetTop - grid_gap;
            }
        }
    }

    /**
     * @param {number} id
     */
    static setActive(id) {
        if (id != this.getActive()) {
            console.log("setActive", id, "was", this.getActive());

            App.findAll("div[id*=RROW][class*=active]").forEach((row) => {
                row.removeClassName("active");

                if (App.isCombinedMode() && !App.getInitParam("cdm_expanded"))
                    this.pack(row);
            });

            const row = App.byId(`RROW-${id}`);

            if (row) {
                this.unpack(row);

                row.removeClassName("Unread");
                row.addClassName("active");

                PluginHost.run(PluginHost.HOOK_ARTICLE_SET_ACTIVE, row.getAttribute("data-article-id"));
            }
        }
    }

    /** @return {number} active article Id */
    static getActive() {
        const row = document.querySelector("#headlines-frame > div[id*=RROW][class*=active]");

        if (row)
            return parseInt(row.getAttribute("data-article-id"));
        else
            return 0;
    }

    /**
     * @param {number} page_offset
     */
    static scrollByPages(page_offset) {
        App.Scrollable.scrollByPages(App.byId("content-insert"), page_offset);
    }

    /**
     * @param {number} offset
     */
    static scroll(offset) {
        App.Scrollable.scroll(App.byId("content-insert"), offset);
    }

    /**
     * @param {number} id article id on mouse in
     */
    static mouseIn(id) {
        this.post_under_pointer = id;
    }

    static mouseOut(/* id */) {
        this.post_under_pointer = false;
    }

    static getUnderPointer() {
        return this.post_under_pointer;
    }
}

// Delegated click handler for article tags rendered by Article.renderTags().
// The tag name travels in a data-tag attribute (plain HTML attribute context,
// where App.escapeHtml() is sufficient) instead of an inline onclick JS string
// literal, which entity escaping cannot protect.
// capture phase on purpose: headline row footer uses onclick="event.stopPropagation()"
// (see Headlines.renderHeadlineRow) and dijit menu items stop click events,
// either would swallow bubbling clicks before they reach a document-level
// bubble listener.
document.addEventListener("click", function(event) {
    const target = /** @type {HTMLElement | null} */ (event.target);

    const tag_link = /** @type {HTMLElement | null} */ (target.closest("a.tag[data-tag]"));

    if (tag_link) {
        event.preventDefault();
        Feeds.searchTag(tag_link.dataset.tag);
        return;
    }

    const attachment = /** @type {HTMLElement | null} */ (target.closest("[data-attachment-url]"));

    if (attachment) {
        Article.popupOpenUrl(attachment.dataset.attachmentUrl);
        return;
    }

    const label_link = /** @type {HTMLElement | null} */ (target.closest("a.label[data-label-id]"));

    if (label_link) {
        event.preventDefault();
        // matches the original inline handler: label clicks must not reach the
        // row's Headlines.click() handler (titleWrap span)
        event.stopPropagation();
        Feeds.open({feed: Number(label_link.dataset.labelId)});
    }
}, true);
