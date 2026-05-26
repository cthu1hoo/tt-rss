"use strict";const Helpers={AppPasswords:{getSelected:function(){return Tables.getSelected("app-password-list")},updateContent:function(e){App.byId("app_passwords_holder").innerHTML=e,dojo.parser.parse("app_passwords_holder")},removeSelected:function(){const e=this.getSelected();e.length==0?alert("No passwords selected."):confirm(__("Remove selected app passwords?"))&&(xhr.post("backend.php",{op:"Pref_Prefs",method:"deleteAppPasswords","ids[]":e},t=>{this.updateContent(t),Notify.close()}),Notify.progress("Loading, please wait..."))},generate:function(){const e=prompt("Password description:");e&&(xhr.post("backend.php",{op:"Pref_Prefs",method:"generateAppPassword",title:e},t=>{this.updateContent(t),Notify.close()}),Notify.progress("Loading, please wait..."))}},Feeds:{clearFeedAccessKeys:function(){return confirm(__("This will invalidate all previously generated feed URLs. Continue?"))&&(Notify.progress("Clearing URLs..."),xhr.post("backend.php",{op:"Pref_Feeds",method:"clearKeys"},()=>{Notify.info("Generated URLs cleared.")})),!1}},Digest:{preview:function(){const e=new fox.SingleUseDialog({title:__("Digest preview"),content:`
					<div class='panel panel-scrollable digest-preview'>
						<div class='text-center'>${__("Loading, please wait...")}</div>
					</div>

					<footer class='text-center'>
						${App.FormFields.submit_tag(__("Close this window"))}
					</footer>
				`}),t=dojo.connect(e,"onShow",function(){dojo.disconnect(t),xhr.json("backend.php",{op:"Pref_Prefs",method:"previewDigest"},s=>{e.domNode.querySelector(".digest-preview").innerHTML=s[0]})});e.show()}},System:{},EventLog:{log_page:0,refresh:function(){this.log_page=0,this.update()},update:function(){xhr.post("backend.php",{op:"Pref_System",severity:dijit.byId("severity").attr("value"),page:Helpers.EventLog.log_page},e=>{dijit.byId("systemTab").attr("content",e),Notify.close()})},nextPage:function(){this.log_page+=1,this.update()},prevPage:function(){this.log_page>0&&(this.log_page-=1),this.update()},clear:function(){confirm(__("Clear event log?"))&&(Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_System",method:"clearLog"},()=>{Helpers.EventLog.refresh()}))}},Profiles:{edit:function(){const e=new fox.SingleUseDialog({id:"profileEditDlg",title:__("Manage profiles"),getSelectedProfiles:function(){return Tables.getSelected("pref-profiles-list")},cloneSelected:function(){const t=this.getSelectedProfiles();if(t.length==1){const s=prompt(__("Name for cloned profile:"));s&&xhr.post("backend.php",{op:"Pref_Prefs",method:"cloneprofile",new_title:s,old_profile:t[0]},()=>{Notify.close(),e.refresh()})}else alert(__("Please select a single profile to clone."))},removeSelected:function(){const t=this.getSelectedProfiles();t.length>0?confirm(__("Remove selected profiles? Active and default profiles will not be removed."))&&(Notify.progress("Removing selected profiles...",!0),xhr.post("backend.php",{op:"Pref_Prefs",method:"remprofiles","ids[]":t},()=>{Notify.close(),e.refresh()})):alert(__("No profiles selected."))},addProfile:function(){if(this.validate()){Notify.progress("Creating profile...",!0);const t={op:"Pref_Prefs",method:"addprofile",title:e.attr("value").newprofile};xhr.post("backend.php",t,()=>{Notify.close(),e.refresh()})}},refresh:function(){xhr.json("backend.php",{op:"Pref_Prefs",method:"getprofiles"},t=>{e.attr("content",`
							<div dojoType='fox.Toolbar'>
								<div dojoType='fox.form.DropDownButton'>
									<span>${__("Select")}</span>
									<div dojoType='dijit.Menu' style='display: none'>
										<div onclick="Tables.select('pref-profiles-list', true)"
											dojoType='dijit.MenuItem'>${__("All")}</div>
										<div onclick="Tables.select('pref-profiles-list', false)"
											dojoType='dijit.MenuItem'>${__("None")}</div>
									</div>
								</div>

								<div class="pull-right">
									<input name='newprofile' dojoType='dijit.form.ValidationTextBox' required='1'>
									${App.FormFields.button_tag(App.FormFields.icon("add_circle")+" "+__("Add"),"",{onclick:"App.dialogOf(this).addProfile()"})}
								</div>
							</div>

							<form onsubmit='return false'>
								<div class='panel panel-scrollable'>
									<table width='100%' id='pref-profiles-list'>
										${t.map(s=>`
											<tr data-row-id="${s.id}">
												<td class='checkbox'>
													${App.FormFields.checkbox_tag("",!1,"",{onclick:"Tables.onRowChecked(this)"})}
												</td>
												<td>
													${s.id>0?`<span dojoType='dijit.InlineEditBox' width='300px' autoSave='false'
															profile-id='${s.id}'>${s.title}
																<script type='dojo/method' event='onChange' args='value'>
																	xhr.post("backend.php",
																		{op: 'Pref_Prefs', method: 'saveprofile', value: value, id: this.attr('profile-id')}, () => {
																			//
																		});
																<\/script>
														</span>`:`${s.title}`}
													${s.active?__("(active)"):""}
													${s.initialized?"":__("(empty)")}
												</td>
											</tr>
										`).join("")}
									</table>
								</div>

								<footer>
									${App.FormFields.button_tag(App.FormFields.icon("delete")+" "+__("Remove selected"),"",{class:"pull-left alt-danger",onclick:"App.dialogOf(this).removeSelected()"})}
									${App.FormFields.button_tag(App.FormFields.icon("content_copy")+" "+__("Clone"),"",{class:"",onclick:"App.dialogOf(this).cloneSelected()"})}
									${App.FormFields.submit_tag(App.FormFields.icon("check")+" "+__("Activate"),{onclick:"App.dialogOf(this).execute()"})}
									${App.FormFields.cancel_dialog_tag(__("Cancel"))}
								</footer>
							</form>
						`)})},execute:function(){const t=this.getSelectedProfiles();t.length==1?confirm(__("Activate selected profile?"))&&(Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Prefs",method:"activateprofile",id:t.toString()},()=>{window.location.reload()})):alert(__("Please choose a profile to activate."))},content:""});e.refresh(),e.show()}},Prefs:{customizeCSS:function(){const e=new fox.SingleUseDialog({title:__("Customize stylesheet"),apply:function(){xhr.post("backend.php",this.attr("value"),()=>{ElementUtils.show("css_edit_apply_msg"),App.byId("user_css_style").innerText=this.attr("value")})},execute:function(){Notify.progress("Saving data...",!0),xhr.post("backend.php",this.attr("value"),()=>{window.location.reload()})},content:`
					<div class='alert alert-info'>
						${__("You can override colors, fonts and layout of your currently selected theme with custom CSS declarations here.")}
					</div>

					${App.FormFields.hidden_tag("op","RPC")}
					${App.FormFields.hidden_tag("method","setpref")}
					${App.FormFields.hidden_tag("key","USER_STYLESHEET")}

					<div id='css_edit_apply_msg' style='display : none'>
						<div class='alert alert-warning'>
							${__("User CSS has been applied, you might need to reload the page to see all changes.")}
						</div>
					</div>

					<textarea class='panel user-css-editor' disabled='true' dojoType='dijit.form.SimpleTextarea'
						style='font-size : 12px;' name='value'>${__("Loading, please wait...")}</textarea>

					<footer>
						<button dojoType='dijit.form.Button' class='alt-success' onclick="App.dialogOf(this).apply()">
							${App.FormFields.icon("check")}
							${__("Apply")}
						</button>
						<button dojoType='dijit.form.Button' class='alt-primary' type='submit'>
							${App.FormFields.icon("refresh")}
							${__("Save and reload")}
						</button>
						<button dojoType='dijit.form.Button' onclick="App.dialogOf(this).hide()">
							${__("Cancel")}
						</button>
					</footer>
				`}),t=dojo.connect(e,"onShow",function(){dojo.disconnect(t),xhr.json("backend.php",{op:"Pref_Prefs",method:"customizeCSS"},s=>{const l=dijit.getEnclosingWidget(e.domNode.querySelector(".user-css-editor"));l.attr("value",s.value),l.attr("disabled",!1)})});e.show()},confirmReset:function(){confirm(__("Reset to defaults?"))&&xhr.post("backend.php",{op:"Pref_Prefs",method:"resetconfig"},e=>{Helpers.Prefs.refresh(),Notify.info(e)})},refresh:function(){xhr.post("backend.php",{op:"Pref_Prefs"},e=>{dijit.byId("prefsTab").attr("content",e),Notify.close()})}},Plugins:{_list_of_plugins:{},_search_query:"",enableSelected:function(){const e=dijit.byId("changePluginsForm");e.validate()&&xhr.post("backend.php",e.getValues(),()=>{Notify.close(),confirm(__("Selected plugins have been enabled. Reload?"))&&window.location.reload()})},search:function(){this._search_query=String(dijit.byId("changePluginsForm").getValues().search),this.render_contents()},reload:function(){xhr.json("backend.php",{op:"Pref_Prefs",method:"getPluginsList"},e=>{this._list_of_plugins=e,this.render_contents()},e=>{this.render_error(e)})},render_error:function(e){const t=document.querySelector(".prefs-plugin-list");t.innerHTML=`<li class='text-error'>${__("Error while loading plugins list: %s.").replace("%s",e)}</li>`},render_contents:function(){const e=document.querySelector(".prefs-plugin-list");e.innerHTML="";let t=0;const s=this._list_of_plugins.is_admin,l=this._search_query.split(/ {1,}/).filter(o=>o.length>0?o:null);this._list_of_plugins.plugins.forEach(o=>{l.length==0||Object.values(o).filter(n=>l.filter(i=>n.toString().indexOf(i)!=-1?i:null).length==l.length).length>0?(++t,e.innerHTML+=`
							<li data-row-value="${App.escapeHtml(o.name)}" data-plugin-local="${o.is_local}"
								data-plugin-name="${App.escapeHtml(o.name)}" title="${o.is_system?__("System plugins are enabled using global configuration."):""}">
								<label class="checkbox ${o.is_system?"system text-info":""}">
									${App.FormFields.checkbox_tag("plugins[]",o.user_enabled||o.system_enabled,o.name,{disabled:o.is_system})}</div>
									<span class='name'>${o.name}:</span>
									<span class="description ${o.is_system?"text-info":""}">
										${o.description}
									</span>
								</label>
								<div class='actions'>
									${o.is_system?App.FormFields.button_tag(App.FormFields.icon("security"),"",{disabled:!0}):""}
									${o.more_info?App.FormFields.button_tag(App.FormFields.icon("help"),"",{class:"alt-info",onclick:`window.open("${App.escapeHtml(o.more_info)}")`}):""}
									${s&&o.is_local?App.FormFields.button_tag(App.FormFields.icon("update"),"",{title:__("Update"),class:"alt-warning","data-update-btn-for-plugin":o.name,style:"display : none",onclick:`Helpers.Plugins.update("${App.escapeHtml(o.name)}")`}):""}
									${s&&o.has_data?App.FormFields.button_tag(App.FormFields.icon("clear"),"",{title:__("Clear data"),onclick:`Helpers.Plugins.clearData("${App.escapeHtml(o.name)}")`}):""}
									${s&&o.is_local?App.FormFields.button_tag(App.FormFields.icon("delete"),"",{title:__("Uninstall"),onclick:`Helpers.Plugins.uninstall("${App.escapeHtml(o.name)}")`}):""}
								</div>
								<div class='version text-muted'>${o.version}</div>
							</li>
						`):e.innerHTML+=App.FormFields.checkbox_tag("plugins[]",o.user_enabled,o.name,{style:"display : none"})}),t==0&&(e.innerHTML+=`<li class='text-center text-info'>${__("Could not find any plugins for this search query.")}</li>`),dojo.parser.parse(e)},clearData:function(e){confirm(__("Clear stored data for %s?").replace("%s",e))&&(Notify.progress("Loading, please wait..."),xhr.post("backend.php",{op:"Pref_Prefs",method:"clearPluginData",name:e},()=>{Helpers.Prefs.refresh()}))},uninstall:function(e){const t=__("Uninstall plugin %s?").replace("%s",e);confirm(t)&&(Notify.progress("Loading, please wait..."),xhr.json("backend.php",{op:"Pref_Prefs",method:"uninstallPlugin",plugin:e},s=>{s&&s.status==1?Helpers.Plugins.reload():Notify.error("Plugin uninstallation failed.")}))},install:function(){const e=new fox.SingleUseDialog({PI_RES_ALREADY_INSTALLED:"PI_RES_ALREADY_INSTALLED",PI_RES_SUCCESS:"PI_RES_SUCCESS",PI_ERR_NO_CLASS:"PI_ERR_NO_CLASS",PI_ERR_NO_INIT_PHP:"PI_ERR_NO_INIT_PHP",PI_ERR_EXEC_FAILED:"PI_ERR_EXEC_FAILED",PI_ERR_NO_TEMPDIR:"PI_ERR_NO_TEMPDIR",PI_ERR_PLUGIN_NOT_FOUND:"PI_ERR_PLUGIN_NOT_FOUND",PI_ERR_NO_WORKDIR:"PI_ERR_NO_WORKDIR",title:__("Available plugins"),need_refresh:!1,entries:!1,search_query:"",installed_plugins:[],onHide:function(){this.need_refresh&&Helpers.Prefs.refresh()},performInstall:function(s){const l=new fox.SingleUseDialog({title:__("Plugin installer"),content:`
						<ul class="panel panel-scrollable contents">
						<li class='text-center'>${__("Installing %s, please wait...").replace("%s",s)}</li>
						</ul>

						<footer class='text-center'>
							${App.FormFields.submit_tag(__("Close this window"))}
						</footer>`}),o=dojo.connect(l,"onShow",function(){dojo.disconnect(o);const n=l.domNode.querySelector(".contents");xhr.json("backend.php",{op:"Pref_Prefs",method:"installPlugin",plugin:s},i=>{if(!i)n.innerHTML=`<li class='text-center text-error'>${__("Operation failed: check event log.")}</li>`;else switch(i.result){case e.PI_RES_SUCCESS:n.innerHTML=`<li class='text-success text-center'>${__("Plugin has been installed.")}</li>`,e.need_refresh=!0;break;case e.PI_RES_ALREADY_INSTALLED:n.innerHTML=`<li class='text-success text-center'>${__("Plugin is already installed.")}</li>`;break;default:n.innerHTML=`
											<li>
												<h3 style="margin-top: 0">${s}</h3>
												<div class='text-error'>${i.result}</div>
												${i.stderr?`<pre class="small text-error pre-wrap">${i.stderr}</pre>`:""}
												${i.stdour?`<pre class="small text-success pre-wrap">${i.stdout}</pre>`:""}
												<p class="small">
													${App.FormFields.icon("error_outline")+" "+__("Exited with RC: %d").replace("%d",i.git_status)}
												</p>
											</li>
										`}})});l.show()},search:function(){this.search_query=this.attr("value").search.toLowerCase(),window.requestIdleCallback(()=>{this.render_contents()})},render_contents:function(){const s=e.domNode.querySelector(".contents");if(!e.entries)s.innerHTML=`<li class='text-center text-error'>${__("Operation failed: check event log.")}</li>`;else{s.innerHTML="";let l=0;const o=e.search_query.split(/ {1,}/).filter(n=>n.length>0?n:null);e.entries.forEach(n=>{const i=e.installed_plugins.filter(r=>n.topics.map(a=>a.replace(/-/g,"_")).includes(r)).length>0;(o.length==0||Object.values(n).filter(r=>o.filter(a=>r.indexOf(a)!=-1?a:null).length==o.length).length>0)&&(++l,s.innerHTML+=`
									<li data-row-value="${App.escapeHtml(n.name)}" class="${i?"plugin-installed":""}">
										${App.FormFields.button_tag(i?App.FormFields.icon("check")+" "+__("Already installed"):App.FormFields.icon("file_download")+" "+__("Install"),"",{class:"alt-primary pull-right",disabled:i,onclick:`App.dialogOf(this).performInstall("${App.escapeHtml(n.name)}")`})}

										<h3>${n.name}
											<a target="_blank" href="${App.escapeHtml(n.html_url)}">
												${App.FormFields.icon("open_in_new_window")}
											</a>
										</h3>

										<div class='small text-muted'>${__("Updated: %s").replace("%s",n.last_update)}</div>

										<div class='description'>${n.description}</div>
									</li>
									`)}),l==0&&(s.innerHTML=`<li class='text-center text-info'>${__("Could not find any plugins for this search query.")}</li>`),dojo.parser.parse(s)}},reload:function(){const s=e.domNode.querySelector(".contents");s.innerHTML=`<li class='text-center'>${__("Looking for plugins...")}</li>`,xhr.json("backend.php",{op:"Pref_Prefs",method:"getAvailablePlugins"},l=>{e.entries=l,e.render_contents()})},content:`
					<div dojoType='fox.Toolbar'>
						<div class='pull-right'>
							<input name="search" placeholder="${__("Search...")}" type="search" dojoType="dijit.form.TextBox" onkeyup="App.dialogOf(this).search()">
						</div>
						<div style='height : 16px'>&nbsp;</div> <!-- disgusting -->
					</div>

					<ul style='clear : both' class="panel panel-scrollable-400px contents plugin-installer-list"> </ul>

					<footer>
						${App.FormFields.button_tag(App.FormFields.icon("refresh")+" "+__("Refresh"),"",{class:"alt-primary",onclick:"App.dialogOf(this).reload()"})}
						${App.FormFields.cancel_dialog_tag(__("Close"))}
					</footer>
				`}),t=dojo.connect(e,"onShow",function(){dojo.disconnect(t),e.installed_plugins=[...document.querySelectorAll("*[data-plugin-name]")].map(s=>s.getAttribute("data-plugin-name")),e.reload()});e.show()},update:function(e=null){const t=new fox.SingleUseDialog({title:__("Update plugins"),need_refresh:!1,plugins_to_update:[],plugins_to_check:[],onHide:function(){this.need_refresh&&Helpers.Prefs.refresh()},performUpdate:function(){const l=t.domNode.querySelector(".update-results");console.log("updating",t.plugins_to_update),t.attr("title",__("Updating...")),l.innerHTML=`<li class='text-center'>${__("Updating, please wait...")}</li>`;let o=!1;xhr.json("backend.php",{op:"Pref_Prefs",method:"updateLocalPlugins",plugins:t.plugins_to_update.join(",")},n=>{n?(l.innerHTML="",n.forEach(i=>{i.rv.git_status==0?t.need_refresh=!0:o=!0,l.innerHTML+=`
								<li>
									<h3>${i.plugin}</h3>
									${i.rv.stderr?`<pre class="small text-error pre-wrap">${i.rv.stderr}</pre>`:""}
									${i.rv.stdout?`<pre class="small text-success pre-wrap">${i.rv.stdout}</pre>`:""}
									<div class="small">
										${i.rv.git_status?App.FormFields.icon("error_outline")+" "+__("Exited with RC: %d").replace("%d",i.rv.git_status):App.FormFields.icon("check")+" "+__("Update done.")}
									</div>
								</li>
								`})):l.innerHTML=`<li class='text-center text-error'>${__("Operation failed: check event log.")}</li>`,t.attr("title",__("Updates complete")),dijit.getEnclosingWidget(t.domNode.querySelector(".update-btn")).attr("disabled",!o)})},checkNextPlugin:function(){const l=t.plugins_to_check.shift();if(l)this.checkUpdates(l);else{const o=t.plugins_to_update.length;o>0?t.attr("title",App.l10n.ngettext("Updates pending for %d plugin","Updates pending for %d plugins",o).replace("%d",o)):t.attr("title",__("No updates available")),dijit.getEnclosingWidget(t.domNode.querySelector(".update-btn")).attr("disabled",o==0)}},checkUpdates:function(l){console.log("checkUpdates",l);const o=t.domNode.querySelector(".update-results");t.attr("title",__("Checking: %s").replace("%s",l)),xhr.json("backend.php",{op:"Pref_Prefs",method:"checkForPluginUpdates",name:l},n=>{n?n.forEach(i=>{if(i.rv){if(i.rv.need_update){t.plugins_to_update.push(i.plugin);const r=dijit.getEnclosingWidget(App.find(`*[data-update-btn-for-plugin="${i.plugin}"]`));r&&r.domNode.show()}(i.rv.need_update||i.rv.git_status!=0)&&(o.innerHTML+=`
										<li><h3>${i.plugin}</h3>
											${i.rv.stderr?`<pre class="small text-error pre-wrap">${i.rv.stderr}</pre>`:""}
											${i.rv.stdout?`<pre class="small text-success pre-wrap">${i.rv.stdout}</pre>`:""}
											<div class="small">
												${i.rv.git_status?App.FormFields.icon("error_outline")+" "+__("Exited with RC: %d").replace("%d",i.rv.git_status):App.FormFields.icon("check")+" "+__("Ready to update")}
											</div>
										</li>
										`)}t.checkNextPlugin()}):o.innerHTML+=`<li class='text-error'>${__("%s: Operation failed: check event log.").replace("%s",l)}</li>`})},content:`
					<ul class="panel panel-scrollable plugin-updater-list update-results">
					</ul>

					<footer>
						${App.FormFields.button_tag(App.FormFields.icon("update")+" "+__("Update"),"",{disabled:!0,class:"update-btn alt-primary",onclick:"App.dialogOf(this).performUpdate()"})}
						${App.FormFields.cancel_dialog_tag(__("Close"))}
					</footer>
				`}),s=dojo.connect(t,"onShow",function(){dojo.disconnect(s),t.plugins_to_update=[],e?t.checkUpdates(e):(t.plugins_to_check=[...document.querySelectorAll("*[data-plugin-name][data-plugin-local=true]")].map(l=>l.getAttribute("data-plugin-name")),t.checkNextPlugin())});t.show()}},OPML:{import:function(){if(App.byId("opml_file").value.length==0)return alert(__("Please choose an OPML file first.")),!1;{Notify.progress("Importing, please wait...",!0);const t=new XMLHttpRequest;return t.open("POST","backend.php",!0),t.onload=function(){Notify.close(),new fox.SingleUseDialog({title:__("OPML Import"),onCancel:function(){this.execute()},execute:function(){const l=dijit.byId("feedTree");l&&l.reload()},content:`
							<div class='alert alert-info'>
								${__("If you have imported labels and/or filters, you might need to reload preferences to see your new data.")}
							</div>
							<div class='panel panel-scrollable'>
								${t.responseText}
							</div>
							<footer class='text-center'>
								<button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
									${__("Close this window")}
								</button>
							</footer>
						`}).show()},t.send(new FormData(App.byId("opml_import_form"))),!1}},export:function(){console.log("export"),window.open("backend.php?op=OPML&method=export&"+dojo.formToQuery("opmlExportForm"))}}};
