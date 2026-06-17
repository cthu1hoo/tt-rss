class NotePlugin {
    static set_click_handler() {
        App.findAll(".article-note[data-note-for]").forEach((note) => {
            note.onclick = (evt) => {
                this.edit(parseInt(/** @type{HTMLElement} */ (evt.currentTarget).getAttribute('data-note-for')));
            }
        });
    }

    /**
     * @param {number} id
     */
    static edit(id) {
        const dialog = new fox.SingleUseDialog({
            title: __("Edit article note"),
            execute: function () {
                if (this.validate()) {
                    Notify.progress("Saving article note...", true);

                    xhr.json("backend.php", this.attr('value'), (reply) => {
                        Notify.close();
                        dialog.hide();

                        if (reply) {
                            App.findAll(`div[data-note-for="${reply.id}"]`).forEach((elem) => {
                                elem.querySelector(".body").innerHTML = reply.note;

                                if (reply.note)
                                    elem.show();
                                else
                                    elem.hide();
                            });
                        }
                    });
                }
            },
            content: __("Loading, please wait...")
        });

        const tmph = dojo.connect(dialog, 'onShow', function () {
            dojo.disconnect(tmph);

            xhr.post("backend.php", App.getPhArgs("note", "edit", {id: id}), (reply) => {
                dialog.attr('content', reply);
            });
        });

        dialog.show();
    }
}

require(['dojo/_base/kernel', 'dojo/ready'], function  (dojo, ready) {
    ready(function() {
        // export to global scope
        Plugins.Note = NotePlugin;

        PluginHost.register(PluginHost.HOOK_HEADLINES_RENDERED, () => {
            NotePlugin.set_click_handler();
        });
    });
});
