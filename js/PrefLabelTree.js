define(["dojo/_base/declare","dojo/dom-construct","lib/CheckBoxTree","dijit/form/DropDownButton"],function(p,f){return p("fox.PrefLabelTree",lib.CheckBoxTree,{setNameById:function(e,t){const l=this.model.store._itemsByIdentity["LABEL:"+e];l&&this.model.store.setValue(l,"name",t)},_createTreeNode:function(e){const t=this.inherited(arguments);if(this.model.store.getValue(e.item,"type")=="label"){const o=dojo.doc.createElement("i"),a=String(e.item.bg_color);o.className="material-icons icon-label",o.id="icon-label-"+String(e.item.bare_id),o.innerHTML="label",o.setStyle({color:a}),f.place(o,t.iconNode,"before")}return t},getIconClass:function(e,t){return!e||this.model.mayHaveChildren(e)?t?"dijitFolderOpened":"dijitFolderClosed":"invisible"},getSelectedLabels:function(){const e=this,t=e.model.getCheckedItems(),l=[];return t.forEach(function(o){l.push(e.model.store.getValue(o,"bare_id"))}),l},reload:function(){xhr.post("backend.php",{op:"Pref_Labels"},e=>{dijit.byId("labelsTab").attr("content",e),Notify.close()})},editLabel:function(e){xhr.json("backend.php",{op:"Pref_Labels",method:"edit",id:e},t=>{const l=t.fg_color,o=t.bg_color?t.bg_color:"#fff7d5";new fox.SingleUseDialog({id:"labelEditDlg",title:__("Edit label"),setLabelColor:function(s,d,i){let r="",n="";d&&i?r="both":d?(r="fg",n=d):i&&(r="bg",n=i);const c=App.byId(`icon-label-${s}`);c&&i&&(c.style.color=i);const h={op:"Pref_Labels",method:"colorset",kind:r,ids:s,fg:d,bg:i,color:n};xhr.post("backend.php",h,()=>{const b=dijit.byId("filterTree");b&&b.reload()})},execute:function(){if(this.validate()){const s=this.attr("value").caption,d=this.attr("value").fg_color,i=this.attr("value").bg_color;dijit.byId("labelTree").setNameById(e,s),this.setLabelColor(e,d,i),this.hide(),xhr.post("backend.php",this.attr("value"),()=>{const r=dijit.byId("filterTree");r&&r.reload()})}},content:`
                        <form onsubmit='return false'>

                        <section>
                            <input style='font-size : 16px; width : 550px; color : ${l}; background : ${o}; transition : background 0.1s linear'
                                id='labelEdit_caption'
                                placeholder="${__("Caption")}"
                                name='caption'
                                dojoType='dijit.form.ValidationTextBox'
                                required='true'
                                value="${App.escapeHtml(t.caption)}">
                        </section>

                        ${App.FormFields.hidden_tag("id",e)}
                        ${App.FormFields.hidden_tag("op","Pref_Labels")}
                        ${App.FormFields.hidden_tag("method","save")}

                        ${App.FormFields.hidden_tag("fg_color",l,{},"labelEdit_fgColor")}
                        ${App.FormFields.hidden_tag("bg_color",o,{},"labelEdit_bgColor")}

                        <section>
                            <table width='100%'>
                                <tr>
                                    <th>${__("Foreground:")}</th>
                                    <th>${__("Background:")}</th>
                                </tr>
                                <tr>
                                    <td class='text-center'>
                                        <div dojoType='dijit.ColorPalette'>
                                            <script type='dojo/method' event='onChange' args='fg_color'>
                                                dijit.byId('labelEdit_fgColor').attr('value', fg_color);
                                                dijit.byId('labelEdit_caption').domNode.setStyle({color: fg_color});
                                            <\/script>
                                        </div>
                                    </td>
                                    <td class='text-center'>
                                        <div dojoType='dijit.ColorPalette'>
                                            <script type='dojo/method' event='onChange' args='bg_color'>
                                                dijit.byId('labelEdit_bgColor').attr('value', bg_color);
                                                dijit.byId('labelEdit_caption').domNode.setStyle({backgroundColor: bg_color});
                                            <\/script>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </section>

                        <footer>
                            <button dojoType='dijit.form.Button' type='submit' class='alt-primary' onclick='App.dialogOf(this).execute()'>
                                ${App.FormFields.icon("save")}
                                ${__("Save")}
                            </button>
                            <button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
                                ${__("Cancel")}
                            </button>
                        </footer>

                        </form>
                    `}).show()})},resetColors:function(){const e=this.getSelectedLabels();if(e.length>0){if(confirm(__("Reset selected labels to default colors?"))){const t={op:"Pref_Labels",method:"colorreset",ids:e.toString()};xhr.post("backend.php",t,()=>{this.reload()})}}else alert(__("No labels selected."))},removeSelected:function(){const e=this.getSelectedLabels();if(e.length>0){if(confirm(__("Remove selected labels?"))){Notify.progress("Removing selected labels...");const t={op:"Pref_Labels",method:"remove",ids:e.toString()};xhr.post("backend.php",t,()=>{this.reload()})}}else alert(__("No labels selected."));return!1}})});
