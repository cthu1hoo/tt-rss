define(["dojo/_base/declare","dojo/dom-construct","lib/CheckBoxTree","dojo/_base/array","dojo/cookie"],function(a,r,h,l,c){return a("fox.PrefFeedTree",lib.CheckBoxTree,{postCreate:function(){this.inherited(arguments);const e=dojo.connect(this,"onLoad",()=>{dojo.disconnect(e),this.checkInactiveFeeds(),this.checkErrorFeeds()});dojo.connect(this,"onClick",t=>{const o=String(t.id),i=o.substr(o.indexOf(":")+1);o.match("FEED:")?CommonDialogs.editFeed(i):o.match("CAT:")&&dijit.byId("feedTree").editCategory(i,t)})},_saveExpandedNodes:function(){if(this.persist&&this.cookieName){const e=[];for(const t in this._openedNodes)e.push(t);localStorage.setItem(this.cookieName,e.join(","))}},_initState:function(){if(this.cookieName="prefs:"+this.cookieName,this._openedNodes={},this.persist&&this.cookieName){let e=localStorage.getItem(this.cookieName);(e==null||e==="")&&(e=c(this.cookieName),c(this.cookieName,null,{expires:-1})),e&&l.forEach(e.split(","),t=>{this._openedNodes[t]=!0},this)}},_createTreeNode:function(e){const t=this.inherited(arguments),o=dojo.doc.createElement("img");e.item.icon&&e.item.icon[0]?o.src=e.item.icon[0]:o.src="images/blank_icon.gif",o.className="icon",r.place(o,t.iconNode,"only");let i=this.model.store.getValue(e.item,"param");i&&(i=dojo.doc.createElement("span"),i.className="feedParam",i.innerHTML=e.item.param[0],r.place(i,t.rowNode,"first"));const d=e.item.id[0],n=parseInt(d.substr(d.indexOf(":")+1));if(d.match("CAT:")&&n>0){const s=new dijit.Menu;s.row_id=n,s.item=e.item,s.addChild(new dijit.MenuItem({label:__("Edit category"),onClick:function(){dijit.byId("feedTree").editCategory(this.getParent().row_id,this.getParent().item)}})),s.addChild(new dijit.MenuItem({label:__("Remove category"),onClick:function(){dijit.byId("feedTree").removeCategory(this.getParent().row_id,this.getParent().item)}})),s.bindDomNode(t.domNode),t._menu=s}else if(d.match("FEED:")){const s=new dijit.Menu;s.row_id=n,s.item=e.item,s.addChild(new dijit.MenuItem({label:__("Edit feed"),onClick:function(){CommonDialogs.editFeed(this.getParent().row_id)}})),s.addChild(new dijit.MenuItem({label:__("Unsubscribe"),onClick:function(){CommonDialogs.unsubscribeFeed(this.getParent().row_id,this.getParent().item.name)}})),s.bindDomNode(t.domNode),t._menu=s}return t},onDndDrop:function(){this.inherited(arguments),this.tree.model.store.save()},getRowClass:function(e,t){let o=!e.error||e.error==""?"dijitTreeRow":"dijitTreeRow Error";return e.updates_disabled>0&&(o+=" UpdatesDisabled"),o},getIconClass:function(e,t){return!e||this.model.store.getValue(e,"type")=="category"?t?"dijitFolderOpened":"dijitFolderClosed":"feed-icon"},reload:function(){const e=App.byId("feed_search"),t=e?e.value:"";xhr.post("backend.php",{op:"Pref_Feeds",search:t},o=>{dijit.byId("feedsTab").attr("content",o),Notify.close()})},checkItemAcceptance:function(e,t,o){const i=dijit.getEnclosingWidget(e).item;t.copyState=function(){return!1};let d=!1;if(t.forInSelectedItems(function(f){d=f.data.item}),!d||!i)return!1;const n=this.tree.model.store.getValue(i,"id"),s=t.tree.model.store.getValue(d,"id");if(s.match("FEED:"))return n.match("CAT:")&&o=="over"||n.match("FEED:")&&o!="over";if(s.match("CAT:"))return n.match("CAT:")&&!n.match("CAT:0")||n.match("root")&&o=="over"},resetFeedOrder:function(){Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"feedsortreset"},()=>{this.reload()})},resetCatOrder:function(){Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"catsortreset"},()=>{this.reload()})},removeCategory:function(e,t){confirm(__("Remove category %s? Any nested feeds would be placed into Uncategorized.").replace("%s",t.name))&&(Notify.progress("Removing category..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"removeCat",ids:e},()=>{Notify.close(),this.reload()}))},removeSelectedFeeds:function(){const e=this.getSelectedFeeds();if(e.length>0){if(confirm(__("Unsubscribe from selected feeds?"))){Notify.progress("Unsubscribing from selected feeds...",!0);const t={op:"Pref_Feeds",method:"remove",ids:e.toString()};xhr.post("backend.php",t,()=>{this.reload()})}}else alert(__("No feeds selected."));return!1},checkErrorFeeds:function(){xhr.json("backend.php",{op:"Pref_Feeds",method:"feedsWithErrors"},e=>{e.length>0&&ElementUtils.show(dijit.byId("pref_feeds_errors_btn").domNode)})},checkInactiveFeeds:function(){xhr.json("backend.php",{op:"Pref_Feeds",method:"inactivefeeds"},e=>{e.length>0&&ElementUtils.show(dijit.byId("pref_feeds_inactive_btn").domNode)})},getSelectedCategories:function(){const e=this,t=e.model.getCheckedItems(),o=[];return t.forEach(function(i){i.id[0].match("CAT:")&&o.push(e.model.store.getValue(i,"bare_id"))}),o},removeSelectedCategories:function(){const e=this.getSelectedCategories();if(e.length>0){if(confirm(__("Remove selected categories?"))){Notify.progress("Removing selected categories...");const t={op:"Pref_Feeds",method:"removeCat",ids:e.toString()};xhr.post("backend.php",t,()=>{this.reload()})}}else alert(__("No categories selected."));return!1},getSelectedFeeds:function(){const e=this,t=e.model.getCheckedItems(),o=[];return t.forEach(function(i){i.id[0].match("FEED:")&&o.push(e.model.store.getValue(i,"bare_id"))}),o},editSelectedFeed:function(){const e=this.getSelectedFeeds();if(e.length==0){alert(__("No feeds selected."));return}if(Notify.close(),e.length>1)return this.editMultiple();CommonDialogs.editFeed(e[0])},editMultiple:function(){const e=this.getSelectedFeeds();if(e.length==0){alert(__("No feeds selected."));return}Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"editfeeds",ids:e.toString()},t=>{Notify.close();try{const o=new fox.SingleUseDialog({title:__("Edit multiple feeds"),toggleField:function(i){const d=i.attr("data-control-for"),n=dijit.getEnclosingWidget(o.domNode.querySelector(`input[name="${d}"]`));if(n.attr("disabled",!i.attr("checked")),console.log(n,n.attr("type")),n.attr("type")=="checkbox"){const s=i.domNode.closest("label");i.attr("checked")?s.removeClassName("text-muted"):s.addClassName("text-muted")}},execute:function(){if(this.validate()&&confirm(__("Save changes to selected feeds?"))){const i=this.attr("value");Object.keys(i).forEach(d=>{const n=i[d];typeof n=="object"&&n.length==0&&(i[d]=["off"])}),Notify.progress("Saving data...",!0),xhr.post("backend.php",i,()=>{o.hide();const d=dijit.byId("feedTree");d&&d.reload()})}},content:t});o.show()}catch(o){App.Error.report(o)}})},editCategory:function(e,t){if(String(t.id)=="CAT:0")return;const o=prompt(__("Rename category to:"),t.name);o&&o!=t.name&&(Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"renamecat",id:e,title:o},()=>{this.reload()}))},createCategory:function(){const e=prompt(__("Category title:"));e&&(Notify.progress("Creating category..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"addCat",cat:e},()=>{Notify.close(),this.reload()}))},batchSubscribe:function(){xhr.json("backend.php",{op:"Pref_Feeds",method:"batchSubscribe"},e=>{const t=new fox.SingleUseDialog({id:"batchSubDlg",title:__("Batch subscribe"),execute:function(){this.validate()&&(Notify.progress(__("Subscribing to feeds..."),!0),xhr.post("backend.php",this.attr("value"),()=>{Notify.close();const o=dijit.byId("feedTree");o&&o.reload(),t.hide()}))},content:`
                        <form onsubmit='return false'>
                            ${App.FormFields.hidden_tag("op","Pref_Feeds")}
                            ${App.FormFields.hidden_tag("method","batchaddfeeds")}

                            <header class='horizontal'>
                                ${__("One valid feed per line (no detection is done)")}
                            </header>

                            <section>
                                <textarea style='font-size : 12px; width : 98%; height: 200px;'
                                    dojoType='fox.form.ValidationTextArea' required='1' name='feeds'></textarea>

                                ${e.enable_cats?`<fieldset>
                                            <label>${__("Place in category:")}</label>
                                            ${e.cat_select}
                                    </fieldset>
                                    `:""}
                            </section>

                            <div id='feedDlg_loginContainer' style='display : none'>
                                <header>${__("Authentication")}</header>
                                <section>
                                    <input dojoType='dijit.form.TextBox' name='login' placeHolder="${__("Login")}">
                                    <input placeHolder="${__("Password")}" dojoType="dijit.form.TextBox" type='password'
                                        autocomplete='new-password' name='pass'></div>
                                </section>
                            </div>

                            <fieldset class='narrow'>
                                <label class='checkbox'><input type='checkbox' name='need_auth' dojoType='dijit.form.CheckBox'
                                        onclick='App.displayIfChecked(this, "feedDlg_loginContainer")'>
                                    ${__("Feeds require authentication.")}
                                </label>
                            </fieldset>

                            <footer>
                                <button dojoType='dijit.form.Button' onclick='App.dialogOf(this).execute()' type='submit' class='alt-primary'>
                                    ${__("Subscribe")}
                                </button>
                                <button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
                                    ${__("Cancel")}
                                </button>
                            </footer>
                        </form>
                    `});t.show()})},showInactiveFeeds:function(){xhr.json("backend.php",{op:"Pref_Feeds",method:"inactivefeeds"},function(e){const t=new fox.SingleUseDialog({id:"inactiveFeedsDlg",title:__("Feeds without recent updates"),getSelectedFeeds:function(){return Tables.getSelected("inactive-feeds-list")},removeSelected:function(){const o=this.getSelectedFeeds();if(o.length>0){if(confirm(__("Remove selected feeds?"))){Notify.progress("Removing selected feeds...",!0);const i={op:"Pref_Feeds",method:"remove",ids:o.toString()};xhr.post("backend.php",i,()=>{Notify.close();const d=dijit.byId("feedTree");d&&d.reload(),t.hide()})}}else alert(__("No feeds selected."))},content:`
                        <div dojoType='fox.Toolbar'>
                            <div dojoType='fox.form.DropDownButton'>
                                <span>${__("Select")}</span>
                                <div dojoType='dijit.Menu' style='display: none'>
                                <div onclick="Tables.select('inactive-feeds-list', true)"
                                    dojoType='dijit.MenuItem'>${__("All")}</div>
                                <div onclick="Tables.select('inactive-feeds-list', false)"
                                    dojoType='dijit.MenuItem'>${__("None")}</div>
                                </div>
                            </div>
                        </div>

                        <div class='panel panel-scrollable'>
                            <table width='100%' id='inactive-feeds-list'>
                                ${e.map(o=>`<tr data-row-id='${o.id}'>
                                    <td class='checkbox'>
                                        <input onclick='Tables.onRowChecked(this)' dojoType='dijit.form.CheckBox' type='checkbox'>
                                    </td>
                                    <td>
                                        <a href='#' "title="${__("Click to edit feed")}" onclick="CommonDialogs.editFeed(${o.id})">
                                            ${App.escapeHtml(o.title)}
                                        </a>
                                    </td>
                                    <td class='text-muted' align='right'>
                                        ${o.last_article}
                                    </td>
                                </tr>
                                `).join("")}
                            </table>
                        </div>

                        <footer>
                            <button style='float : left' class='alt-danger' dojoType='dijit.form.Button' onclick='App.dialogOf(this).removeSelected()'>
                                ${__("Unsubscribe from selected feeds")}
                            </button>
                            <button dojoType='dijit.form.Button' class='alt-primary' type='submit'>
                                ${__("Close this window")}
                            </button>
                        </footer>
                    `});t.show()})}})});
