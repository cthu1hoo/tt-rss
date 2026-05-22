"use strict";class CommonDialogs{static closeInfoBox(){const i=dijit.byId("infoBox");i&&i.hide()}static safeModeWarning(){new fox.SingleUseDialog({title:__("Safe mode"),content:`<div class='alert alert-info'>
					${__("Tiny Tiny RSS is running in safe mode. All themes and plugins are disabled. You will need to log out and back in to disable it.")}
				</div>
				<footer class='text-center'>
					<button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
						${__("Close this window")}
					</button>
				</footer>`}).show()}static subscribeToFeed(){xhr.json("backend.php",{op:"Feeds",method:"subscribeToFeed"},i=>{const s=new fox.SingleUseDialog({title:__("Subscribe to feed"),content:`
							<form onsubmit='return false'>

								${App.FormFields.hidden_tag("op","Feeds")}
								${App.FormFields.hidden_tag("method","add")}

								<div id='fadd_error_message' style='display : none' class='alert alert-danger'></div>

								<div id='fadd_multiple_notify' style='display : none'>
									<div class='alert alert-info'>
										${__("Provided URL is a HTML page referencing multiple feeds, please select required feed from the dropdown menu below.")}
									</div>
								</div>

								<section>
									<fieldset>
										<div class='pull-right'><img style='display : none' id='feed_add_spinner' src='${App.getInitParam("icon_oval")}'></div>
										<input style='font-size : 16px; width : 500px;'
											placeHolder="${__("Feed or site URL")}"
											dojoType='dijit.form.ValidationTextBox'
											required='1' name='feed' id='feedDlg_feedUrl'>
									</fieldset>

									${App.getInitParam("enable_feed_cats")?`
										<fieldset>
											<label>${__("Place in category:")}</label>
											${i.cat_select}
										</fieldset>
									`:""}

									<fieldset>
										<label>${__("Update interval:")}</label>
										${App.FormFields.select_hash("update_interval",0,i.intervals.update)}
									</fieldset>
								</section>

								<div id="feedDlg_feedsContainer" style="display : none">
									<header>${__("Available feeds")}</header>
									<section>
										<fieldset>
											<select id="feedDlg_feedContainerSelect"
												dojoType="fox.form.Select" size="3">
												<script type="dojo/method" event="onChange" args="value">
													dijit.byId("feedDlg_feedUrl").attr("value", value);
												<\/script>
											</select>
										</fieldset>
									</section>
								</div>

								<div id='feedDlg_loginContainer' style='display : none'>
									<section>
										<fieldset>
											<input dojoType="dijit.form.TextBox" name='login'"
												placeHolder="${__("Login")}"
												autocomplete="new-password"
												style="width : 10em;">
											<input
												placeHolder="${__("Password")}"
												dojoType="dijit.form.TextBox" type='password'
												autocomplete="new-password"
												style="width : 10em;" name='pass'">
										</fieldset>
									</section>
								</div>

								<section>
									<label class='checkbox'>
										<input type='checkbox' name='need_auth' dojoType='dijit.form.CheckBox' id='feedDlg_loginCheck'
													onclick='App.displayIfChecked(this, "feedDlg_loginContainer")'>
												${__("This feed requires authentication.")}
									</label>
								</section>

								<footer>
									<button dojoType='dijit.form.Button' class='alt-primary' type='submit'
										onclick='App.dialogOf(this).execute()'>
										${__("Subscribe")}
									</button>
									<button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
										${__("Cancel")}
									</button>
								</footer>
							</form>
						`,show_error:function(t,d){const o=App.byId("fadd_error_message");o.innerHTML=`${t}${d?`<br><br><h4>${__("Additional information")}</h4>${d}`:""}`,ElementUtils.show(o)},execute:function(){if(this.validate()){console.log(dojo.objectToQuery(this.attr("value")));const t=this.attr("value").feed;ElementUtils.show("feed_add_spinner"),ElementUtils.hide("fadd_error_message"),xhr.json("backend.php",this.attr("value"),d=>{try{if(!d){ElementUtils.hide("feed_add_spinner"),alert(__("Failed to parse output. This can indicate server timeout and/or network issues. Backend output was logged to browser console."));return}const o=d.result;switch(Notify.close(),ElementUtils.hide("feed_add_spinner"),console.log(o),parseInt(o.code)){case 0:s.show_error(__("You are already subscribed to this feed."));break;case 1:s.hide(),Notify.info(__("Subscribed to %s").replace("%s",t)),App.isPrefs()?dijit.byId("feedTree").reload():Feeds.reload();break;case 2:s.show_error(__("Specified URL seems to be invalid."));break;case 3:s.show_error(__("Specified URL doesn't seem to contain any feeds."),App.escapeHtml(o.message));break;case 4:{const e=o.feeds;ElementUtils.show("fadd_multiple_notify");const l=dijit.byId("feedDlg_feedContainerSelect");for(;l.getOptions().length>0;)l.removeOption(0);l.addOption({value:"",label:__("Expand to select feed")});for(const a in e)e.hasOwnProperty(a)&&l.addOption({value:a,label:e[a]});ElementUtils.show("feedDlg_feedsContainer")}break;case 5:s.show_error(__("Couldn't download the specified URL."),App.escapeHtml(o.message));break;case 6:s.show_error(__("Invalid content."),App.escapeHtml(o.message));break;case 7:s.show_error(__("Error while creating feed database entry."));break;case 8:s.show_error(__("You are not allowed to perform this operation."));break}}catch(o){console.error(d),App.Error.report(o)}})}}});s.show()})}showFeedsWithErrors(){xhr.json("backend.php",{op:"Pref_Feeds",method:"feedsWithErrors"},i=>{const s=new fox.SingleUseDialog({id:"errorFeedsDlg",title:__("Feeds with update errors"),getSelectedFeeds:function(){return Tables.getSelected("error-feeds-list")},removeSelected:function(){const t=this.getSelectedFeeds();if(t.length>0){if(confirm(__("Remove selected feeds?"))){Notify.progress("Removing selected feeds...",!0);const d={op:"Pref_Feeds",method:"remove",ids:t.toString()};xhr.post("backend.php",d,()=>{Notify.close(),s.hide(),App.isPrefs()?dijit.byId("feedTree").reload():Feeds.reload()})}}else alert(__("No feeds selected."))},debugSelected:function(){const t=this.getSelectedFeeds();if(t.length>0){if(confirm(__("Debug selected feeds?"))){Notify.progress("Opening debugger for selected feeds...",!0);for(let d=0;d<t.length;d++)App.postOpenWindow("backend.php",{op:"Feeds",method:"updatedebugger",feed_id:t[d],csrf_token:__csrf_token})}}else alert(__("No feeds selected."))},content:`
					<div dojoType="fox.Toolbar">
						<div dojoType="fox.form.DropDownButton">
							<span>${__("Select")}</span>
							<div dojoType="dijit.Menu" style="display: none">
								<div onclick="Tables.select('error-feeds-list', true)"
									dojoType="dijit.MenuItem">${__("All")}</div>
								<div onclick="Tables.select('error-feeds-list', false)"
									dojoType="dijit.MenuItem">${__("None")}</div>
							</div>
						</div>
					</div>

					<div class='panel panel-scrollable'>
						<table width='100%' id='error-feeds-list'>

						${i.map(t=>`
							<tr data-row-id='${t.id}' style='vertical-align: top'>
								<td class='checkbox'>
									<input onclick='Tables.onRowChecked(this)' dojoType="dijit.form.CheckBox"
										type="checkbox">
								</td>
								<td>
									<a href="#" title="${__("Click to edit feed")}" onclick="CommonDialogs.editFeed(${t.id})">
										${App.escapeHtml(t.title)}
									</a>
								</td>
								<td class='text-muted small' align='right' width='50%'>
										${App.escapeHtml(t.last_error)}
								</td>
								</tr>
						`).join("")}
						</table>
					</div>

					<footer>
						<button style='float : left' class='alt-danger' dojoType='dijit.form.Button' onclick='App.dialogOf(this).removeSelected()'>
							${__("Unsubscribe from selected feeds")}
						</button>
						<button style='float : left' class='alt-info' dojoType='dijit.form.Button' onclick='App.dialogOf(this).debugSelected()'>
							${__("Debug selected feeds")}
						</button>
						<button dojoType='dijit.form.Button' class='alt-primary' type='submit'>
							${__("Close this window")}
						</button>
					</footer>
				`});s.show()})}static addLabel(){const i=prompt(__("Please enter label caption:"),"");if(i!=null&&i.trim().length>0){const s={op:"Pref_Labels",method:"add",caption:i.trim()};Notify.progress("Loading, please wait...",!0),xhr.post("backend.php",s,()=>{dijit.byId("labelTree")?dijit.byId("labelTree").reload():Feeds.reload()})}}static unsubscribeFeed(i,s){const t=__("Unsubscribe from %s?").replace("%s",s);if(typeof s>"u"||confirm(t)){Notify.progress("Removing feed...");const d={op:"Pref_Feeds",quiet:1,method:"remove",ids:i};xhr.post("backend.php",d,()=>{App.isPrefs()?dijit.byId("feedTree").reload():(i==Feeds.getActive()&&setTimeout(()=>{Feeds.openDefaultFeed()},100),i<0&&Feeds.reload())})}return!1}static editFeed(i){if(i<=0)return alert(__("You can't edit this kind of feed."));console.log("editFeed",{op:"Pref_Feeds",method:"editfeed",id:i});const t=new fox.SingleUseDialog({id:"feedEditDlg",title:__("Edit feed"),feed_title:"",E_ICON_FILE_TOO_LARGE:"E_ICON_FILE_TOO_LARGE",E_ICON_RENAME_FAILED:"E_ICON_RENAME_FAILED",E_ICON_UPLOAD_FAILED:"E_ICON_UPLOAD_FAILED",E_ICON_UPLOAD_SUCCESS:"E_ICON_UPLOAD_SUCCESS",unsubscribe:function(){confirm(__("Unsubscribe from %s?").replace("%s",this.feed_title))&&(t.hide(),CommonDialogs.unsubscribeFeed(i))},uploadIcon:function(o){if(o.files.length!=0){const e=o.files[0];if(e.type.indexOf("image/")==-1){alert(__("Please select an image file."));return}const l=new FormData;l.append("icon_file",e),l.append("feed_id",i),l.append("op","Pref_Feeds"),l.append("method","uploadIcon"),l.append("csrf_token",App.getInitParam("csrf_token"));const a=new XMLHttpRequest;a.open("POST","backend.php",!0),a.onload=function(){const n=JSON.parse(this.responseText);switch(n.rc){case t.E_ICON_FILE_TOO_LARGE:alert(__("Icon file is too large."));break;case t.E_ICON_UPLOAD_FAILED:alert(__("Upload failed."));break;case t.E_ICON_UPLOAD_SUCCESS:{App.isPrefs()?dijit.byId("feedTree").reload():Feeds.reload();const r=t.domNode.querySelector(".feedIcon");r&&(r.src=n.icon_url,r.show()),o.value=""}break;default:alert(this.responseText);break}},a.send(l)}},removeIcon:function(o){return confirm(__("Remove stored feed icon?"))&&(Notify.progress("Removing feed icon...",!0),xhr.post("backend.php",{op:"Pref_Feeds",method:"removeicon",feed_id:o},()=>{Notify.info("Feed icon removed."),App.isPrefs()?dijit.byId("feedTree").reload():Feeds.reload();const e=t.domNode.querySelector(".feedIcon");e&&(e.src="",e.hide())})),!1},execute:function(){return this.validate()?(Notify.progress("Saving data...",!0),xhr.post("backend.php",t.attr("value"),()=>{t.hide(),Notify.close(),App.isPrefs()?dijit.byId("feedTree")&&dijit.byId("feedTree").reload():Feeds.reload()}),!0):!1},content:__("Loading, please wait...")}),d=dojo.connect(t,"onShow",function(){dojo.disconnect(d),xhr.json("backend.php",{op:"Pref_Feeds",method:"editfeed",id:i},o=>{const e=o.feed,l=o.user.access_level==App.UserAccessLevels.ACCESS_LEVEL_READONLY;t.feed_title=e.title;const a={include_in_digest:[e.include_in_digest,__("Include in e-mail digest")],always_display_enclosures:[e.always_display_enclosures,__("Always display image attachments")],hide_images:[e.hide_images,__("Do not embed media")],cache_images:[e.cache_images,__("Cache media")],mark_unread_on_update:[e.mark_unread_on_update,__("Mark updated articles as unread")]};t.attr("content",`
				<form onsubmit="return false">
					<div dojoType="dijit.layout.TabContainer" style="height : 450px">
						<div dojoType="dijit.layout.ContentPane" title="${__("General")}">

							${App.FormFields.hidden_tag("id",i)}
							${App.FormFields.hidden_tag("op","Pref_Feeds")}
							${App.FormFields.hidden_tag("method","editSave")}

							<section>
								<fieldset>
									<input dojoType='dijit.form.ValidationTextBox' required='1'
										placeHolder="${__("Feed title")}"
										style='font-size : 16px; width: 530px' name='title' value="${App.escapeHtml(e.title)}">
								</fieldset>

								<fieldset>
									<label>${__("URL:")}</label>
									<input dojoType='dijit.form.ValidationTextBox' required='1'
										placeHolder="${__("Feed URL")}"
										regExp='^(http|https)://.*' style='width : 300px'
										name='feed_url' value="${App.escapeHtml(e.feed_url)}">

									${e.last_error?`<i class="material-icons"
											title="${App.escapeHtml(e.last_error)}">error</i>
										`:""}
								</fieldset>

								${o.cats.enabled?`
									<fieldset>
										<label>${__("Place in category:")}</label>
										${o.cats.select}
									</fieldset>
									`:""}

								<fieldset>
									<label>${__("Site URL:")}</label>
									<input dojoType='dijit.form.ValidationTextBox' required='1'
										placeHolder="${__("Site URL")}"
										regExp='^(http|https)://.*' style='width : 300px'
										name='site_url' value="${App.escapeHtml(e.site_url)}">
								</fieldset>

								${o.lang.enabled?`
									<fieldset>
										<label>${__("Language:")}</label>
										${App.FormFields.select_tag("feed_language",e.feed_language?e.feed_language:o.lang.default,o.lang.all)}
									</fieldset>
									`:""}

								<hr/>

								<fieldset>
									<label>${__("Update interval:")}</label>
									${App.FormFields.select_hash("update_interval",l?-1:e.update_interval,o.intervals.update,{disabled:l})}
								</fieldset>
								<fieldset>
									<label>${__("Article purging:")}</label>

									${App.FormFields.select_hash("purge_interval",e.purge_interval,o.intervals.purge,o.force_purge?{disabled:1}:{})}

								</fieldset>
							</section>
						</div>
						<div dojoType="dijit.layout.ContentPane" title="${__("Authentication")}">
							<section>
								<fieldset>
									<label>${__("Login:")}</label>
									<input dojoType='dijit.form.TextBox'
										autocomplete='new-password'
										name='auth_login' value="${App.escapeHtml(e.auth_login)}">
								</fieldset>
								<fieldset>
								<label>${__("Password:")}</label>
									<input dojoType='dijit.form.TextBox' type='password' name='auth_pass'
										autocomplete='new-password'
										value="${App.escapeHtml(e.auth_pass)}">
								</fieldset>
							</section>
						</div>
						<div dojoType="dijit.layout.ContentPane" title="${__("Options")}">
							<section class="narrow">
								${Object.keys(a).map(n=>`
										<fieldset class='narrow'>
											<label class="checkbox">
												${App.FormFields.checkbox_tag(n,a[n][0])}
												${a[n][1]}
											</label>
										</fieldset>
									`).join("")}
							</section>
						</div>
						<div dojoType="dijit.layout.ContentPane" title="${__("Icon")}">
							<div><img class='feedIcon' style="${e.icon?"":"display : none"}" src="${e.icon?App.escapeHtml(e.icon):""}"></div>

							<label class="dijitButton">
								${App.FormFields.icon("file_upload")}
								${__("Upload new icon...")}
								<input style="display: none" type="file" onchange="App.dialogOf(this).uploadIcon(this)">
							</label>

							${App.FormFields.button_tag(App.FormFields.icon("delete")+" "+__("Remove"),"",{class:"alt-danger",onclick:"App.dialogOf(this).removeIcon("+i+")"})}
						</div>
						<div dojoType="dijit.layout.ContentPane" title="${__("Plugins")}">
							${o.plugin_data}
						</div>
					</div>
					<footer>
						${App.FormFields.button_tag(App.FormFields.icon("delete")+" "+__("Unsubscribe"),"",{class:"pull-left alt-danger",onclick:"App.dialogOf(this).unsubscribe()"})}
						${App.FormFields.submit_tag(App.FormFields.icon("save")+" "+__("Save"),{onclick:"App.dialogOf(this).execute()"})}
						${App.FormFields.cancel_dialog_tag(__("Cancel"))}
					</footer>
				</form>
				`)})});t.show()}static generatedFeed(i,s,t=""){Notify.progress("Loading, please wait...",!0),xhr.json("backend.php",{op:"Pref_Feeds",method:"getsharedurl",id:i,is_cat:s,search:t},d=>{try{new fox.SingleUseDialog({title:__("Show as feed"),regenFeedKey:function(e,l){if(confirm(__("Generate new syndication address for this feed?"))){Notify.progress("Trying to change address...",!0);const a={op:"Pref_Feeds",method:"regenFeedKey",id:e,is_cat:l};xhr.json("backend.php",a,n=>{const r=n.link,c=this.domNode.querySelector(".generated_url");r&&c?(c.innerHTML=c.innerHTML.replace(/&amp;key=.*$/,"&amp;key="+r),c.href=c.href.replace(/&key=.*$/,"&key="+r),Notify.close()):Notify.error("Could not change feed URL.")})}return!1},content:`
						<header>${__("%s can be accessed via the following secret URL:").replace("%s",App.escapeHtml(d.title))}</header>
						<section>
							<div class='panel text-center'>
								<a class='generated_url' href="${App.escapeHtml(d.link)}" target='_blank'>${App.escapeHtml(d.link)}</a>
							</div>
						</section>
						<footer>
							<button dojoType='dijit.form.Button' style='float : left' class='alt-info'
								onclick='window.open("https://tt-rss.org/wiki/GeneratedFeeds")'>
								<i class='material-icons'>help</i> ${__("More info...")}</button>
							<button dojoType='dijit.form.Button' onclick="return App.dialogOf(this).regenFeedKey('${i}', '${s}')">
								${App.FormFields.icon("refresh")}
								${__("Generate new URL")}
							</button>
							<button dojoType='dijit.form.Button' class='alt-primary' type='submit'>
								${__("Close this window")}
							</button>
						</footer>
					`}).show(),Notify.close()}catch(o){App.Error.report(o)}})}}
