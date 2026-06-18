// @ts-check

define(["dojo/_base/declare", "dojo/data/ItemFileWriteStore"], function (declare) {

    /** @type {Partial<ItemFileWriteStore> & ThisType<ItemFileWriteStore>} */
    const proto = {
        _saveEverything: function (saveCompleteCallback, saveFailedCallback, newFileContentString) {

            dojo.xhrPost({
                url: "backend.php",
                content: {
                    op: "Pref_Filters", method: "savefilterorder",
                    payload: newFileContentString
                },
                error: saveFailedCallback,
                load: saveCompleteCallback
            });
        },
    };

    return declare("fox.PrefFilterStore", dojo.data.ItemFileWriteStore, proto);
});


