"use strict";const Users={reload:function(e){return new Promise((s,t)=>{const o=App.byId("user_search"),l=o?o.value:"";xhr.post("backend.php",{op:"Pref_Users",sort:e,search:l},i=>{dijit.byId("usersTab").attr("content",i),Notify.close(),s()},i=>{t(i)})})},add:function(){const e=prompt(__("Please enter username:"),"");e&&(Notify.progress("Adding user..."),xhr.post("backend.php",{op:"Pref_Users",method:"add",login:e},s=>{Users.reload().then(()=>{Notify.info(s)})}))},edit:function(e){xhr.json("backend.php",{op:"Pref_Users",method:"edit",id:e},s=>{const t=s.user,o=t.id==1,l=new fox.SingleUseDialog({id:"userEditDlg",title:__("Edit user"),execute:function(){this.validate()&&(Notify.progress("Saving data...",!0),xhr.post("backend.php",this.attr("value"),i=>{l.hide(),Users.reload().then(()=>{Notify.info(i)})}))},content:`
					<form onsubmit='return false'>

						${App.FormFields.hidden_tag("id",t.id.toString())}
						${App.FormFields.hidden_tag("op","Pref_Users")}
						${App.FormFields.hidden_tag("method","editSave")}

						<div dojoType="dijit.layout.TabContainer" style="height : 400px">
							<div dojoType="dijit.layout.ContentPane" title="${__("Edit user")}">

								<section>
									<fieldset>
										<label>${__("Login:")}</label>
										<input style='font-size : 16px'
											${o?"disabled='1'":""}
											dojoType='dijit.form.ValidationTextBox' required='1'
											name='login' value="${App.escapeHtml(t.login)}">

										${o?App.FormFields.hidden_tag("login",t.login):""}
									</fieldset>

									<hr/>

									<fieldset>
										<label>${__("Access level: ")}</label>
										${App.FormFields.select_hash("access_level",t.access_level,s.access_level_names,{disabled:o.toString()},"",{numeric_sort:!0})}

										${o?App.FormFields.hidden_tag("access_level",t.access_level.toString()):""}
									</fieldset>
									<fieldset>
										<label>${__("New password:")}</label>
										<input dojoType='dijit.form.TextBox' type='password' size='20'
											placeholder='${__("Change password")}' name='password'>
									</fieldset>
									<fieldset>
									<label></label>
									<label class="checkbox">
										${App.FormFields.checkbox_tag("otp_enabled",t.otp_enabled)}
										${__("OTP enabled")}
									</fieldset>

									<hr/>

									<fieldset>
										<label>${__("E-mail:")}</label>
										<input dojoType='dijit.form.TextBox' size='30' name='email'
											value="${App.escapeHtml(t.email)}">
									</fieldset>
								</section>
							</div>
							<div dojoType="dijit.layout.ContentPane" title="${__("User details")}">
								<script type='dojo/method' event='onShow' args='evt'>
									if (this.domNode.querySelector('.loading')) {
										xhr.post("backend.php", {op: 'Pref_Users', method: 'userdetails', id: ${t.id}}, (reply) => {
											this.attr('content', reply);
										});
									}
								<\/script>
								<span class='loading'>${__("Loading, please wait...")}</span>
							</div>
						</div>

						<footer>
							<button dojoType='dijit.form.Button' class='alt-primary' type='submit' onclick='App.dialogOf(this).execute()'>
								${App.FormFields.icon("save")}
								${__("Save")}
							</button>
							<button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
								${__("Cancel")}
							</button>
						</footer>
					</form>
				`});l.show()})},resetSelected:function(){const e=this.getSelection();if(e.length==0){alert(__("No users selected."));return}if(e.length>1){alert(__("Please select one user."));return}if(confirm(__("Reset password of selected user?"))){Notify.progress("Resetting password for selected user...");const s=e[0];xhr.post("backend.php",{op:"Pref_Users",method:"resetPass",id:s},t=>{Notify.close(),Notify.info(t,!0)})}},removeSelected:function(){const e=this.getSelection();if(e.length>0){if(confirm(__("Remove selected users? Neither default admin nor your account will be removed."))){Notify.progress("Removing selected users...");const s={op:"Pref_Users",method:"remove",ids:e.toString()};xhr.post("backend.php",s,()=>{this.reload()})}}else alert(__("No users selected."))},getSelection:function(){return Tables.getSelected("users-list")}};
