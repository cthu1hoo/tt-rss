"use strict";class Filters{static edit(c=null){const n=new fox.SingleUseDialog({id:"filterEditDlg",title:c?__("Edit filter"):__("Create new filter"),ACTION_TAG:4,ACTION_SCORE:6,ACTION_LABEL:7,ACTION_PLUGIN:9,ACTION_REMOVE_TAG:10,PARAM_ACTIONS:[4,6,7,9,10],filter_info:{},test:function(){const e=new fox.SingleUseDialog({title:"Test Filter",results:0,limit:100,max_offset:1e4,getTestResults:function(t,s){t.method="testFilterDo",t.offset=s,t.limit=e.limit,xhr.json("backend.php",t,i=>{try{if(i&&e&&e.open){const o=e.domNode.querySelector(".loading-message"),d=e.domNode.querySelector(".filter-results-list");if(i.pre_filtering_count>0&&(e.results+=i.items.length,o.innerHTML=__("Looking for articles (%d processed, %f found)...").replace("%f",e.results).replace("%d",s),d.innerHTML+=i.items.reduce((r,a)=>r+`<li title="${App.escapeHtml(a.rules.join(`
`))}"><span class='title'>${a.title}</span>
												&mdash; <span class='feed'>${a.feed_title}</span>, <span class='date'>${a.date}</span>
												<div class='preview text-muted'>${a.content_preview}</div></li>`,""),i.pre_filtering_count===e.limit&&e.results<30&&s<e.max_offset)){window.setTimeout(function(){e.getTestResults(t,s+e.limit)},0);return}e.domNode.querySelector(".loading-indicator").hide(),e.results==0?(d.innerHTML=`<li class="text-center text-muted">
											${__("No recent articles matching this filter have been found.")}</li>`,o.innerHTML=__("Articles matching this filter:")):o.innerHTML=__("Found at least %d articles matching this filter:").replace("%d",e.results)}else i?console.log("getTestResults: dialog closed, bailing out."):(console.log("getTestResults: can't parse results object"),e.domNode.querySelector(".loading-indicator").hide(),Notify.error("Error while trying to get filter test results."))}catch(o){App.Error.report(o)}})},content:`
						<div class="text-muted">
							<img class="loading-indicator icon-three-dots" src="${App.getInitParam("icon_three_dots")}">
							<span class="loading-message">${__("Looking for articles...")}</span>
						</div>

						<ul class='panel panel-scrollable list list-unstyled filter-results-list'></ul>

						<footer class='text-center'>
							<button dojoType='dijit.form.Button' type='submit' class='alt-primary'>${__("Close this window")}</button>
						</footer>
					`}),l=dojo.connect(e,"onShow",null,function(){dojo.disconnect(l),e.getTestResults(n.attr("value"),0)});e.show()},insertRule:function(e,l){const t=dojo.formToJson("filter_new_rule_form");xhr.post("backend.php",{op:"Pref_Filters",method:"printrulename",rule:t},s=>{try{const i=document.createElement("li");i.addClassName("rule"),i.innerHTML=`${App.FormFields.checkbox_tag("",!1,"",{onclick:"Lists.onRowChecked(this)"})}
								<span class="name" onclick='App.dialogOf(this).onRuleClicked(this)'>${s}</span>
								<span class="payload" >${App.FormFields.hidden_tag("rule[]",t)}</span>`,dojo.parser.parse(i),l?e.replaceChild(i,l):e.appendChild(i)}catch(i){App.Error.report(i)}})},insertAction:function(e,l){const t=document.forms.filter_new_action_form;t.action_id.value==7?t.action_param.value=t.action_param_label.value:t.action_id.value==9&&(t.action_param.value=t.action_param_plugin.value);const s=dojo.formToJson(t);xhr.post("backend.php",{op:"Pref_Filters",method:"printactionname",action:s},i=>{try{const o=document.createElement("li");o.addClassName("action"),o.innerHTML=`${App.FormFields.checkbox_tag("",!1,"",{onclick:"Lists.onRowChecked(this)"})}
								<span class="name" onclick='App.dialogOf(this).onActionClicked(this)'>${i}</span>
								<span class="payload">${App.FormFields.hidden_tag("action[]",s)}</span>`,dojo.parser.parse(o),l?e.replaceChild(o,l):e.appendChild(o)}catch(o){App.Error.report(o)}})},editRule:function(e,l=null){const t=new fox.SingleUseDialog({id:"filterNewRuleDlg",title:l?__("Edit rule"):__("Add rule"),execute:function(){this.validate()&&(n.insertRule(App.byId("filterDlg_Matches"),e),this.hide())},content:__("Loading, please wait...")}),s=dojo.connect(t,"onShow",null,function(){dojo.disconnect(s);let i;l?i=JSON.parse(l):i={reg_exp:"",filter_type:1,feed_id:["0"],inverse:!1},console.log(i,n.filter_info),xhr.json("backend.php",{op:"Pref_Filters",method:"editrule",ids:i.feed_id.join(",")},function(o){t.attr("content",`
							<form name="filter_new_rule_form" id="filter_new_rule_form" onsubmit="return false">

								<section>
									<textarea dojoType="fox.form.ValidationTextArea"
										required="true" id="filterDlg_regExp" ValidRegExp="true"
										rows="4" style="font-size : 14px; width : 530px; word-break: break-all"
										name="reg_exp">${i.reg_exp}</textarea>

									<div dojoType="dijit.Tooltip" id="filterDlg_regExp_tip" connectId="filterDlg_regExp" position="below"></div>

									<fieldset>
										<label class="checkbox">
											${App.FormFields.checkbox_tag("inverse",i.inverse)}
											${__("Inverse regular expression matching")}
										</label>
									</fieldset>
									<fieldset>
										<label style="display : inline">${__("on")}</label>
										${App.FormFields.select_hash("filter_type",i.filter_type,n.filter_info.filter_types)}
										<label style="padding-left : 10px; display : inline">${__("in")}</label>
									</fieldset>
									<fieldset>
										<span id="filterDlg_feeds">
											${o.multiselect}
										</span>
									</fieldset>
								</section>

								<footer>
									${App.FormFields.button_tag(App.FormFields.icon("help")+" "+__("More info"),"",{class:"pull-left alt-info",onclick:"window.open('https://tt-rss.org/wiki/ContentFilters')"})}
									${App.FormFields.submit_tag(App.FormFields.icon("save")+" "+__("Save"),{onclick:"App.dialogOf(this).execute()"})}
									${App.FormFields.cancel_dialog_tag(__("Cancel"))}
								</footer>

							</form>
						`)})});t.show()},editAction:function(e,l){const t=new fox.SingleUseDialog({title:l?__("Edit action"):__("Add action"),select_labels:function(i,o,d,r={},a=""){const _=Object.values(d).map(f=>f.caption);return App.FormFields.select_tag(i,o,_,r,a)},toggleParam:function(i){const o=parseInt(i.value);dijit.byId("filterDlg_actionParam").domNode.hide(),dijit.byId("filterDlg_actionParamLabel").domNode.hide(),dijit.byId("filterDlg_actionParamPlugin").domNode.hide(),o==n.ACTION_LABEL?dijit.byId("filterDlg_actionParamLabel").domNode.show():o==n.ACTION_PLUGIN?dijit.byId("filterDlg_actionParamPlugin").domNode.show():n.PARAM_ACTIONS.indexOf(o)!=-1&&dijit.byId("filterDlg_actionParam").domNode.show()},execute:function(){this.validate()&&(n.insertAction(App.byId("filterDlg_Actions"),e),this.hide())},content:__("Loading, please wait...")}),s=dojo.connect(t,"onShow",null,function(){dojo.disconnect(s);let i;l?i=JSON.parse(l):i={action_id:2,action_param:""},console.log(i),t.attr("content",`
						<form name="filter_new_action_form" id="filter_new_action_form" onsubmit="return false;">
							<section>
								${App.FormFields.select_hash("action_id",-1,n.filter_info.action_types,{onchange:"App.dialogOf(this).toggleParam(this)"},"filterDlg_actionSelect")}

								<input dojoType="dijit.form.TextBox"
									id="filterDlg_actionParam" style="$param_hidden"
									name="action_param" value="${App.escapeHtml(i.action_param)}">

								${t.select_labels("action_param_label",i.action_param,n.filter_info.labels,{},"filterDlg_actionParamLabel")}

								${App.FormFields.select_hash("action_param_plugin",i.action_param,n.filter_info.plugin_actions,{},"filterDlg_actionParamPlugin")}
							</section>
							<footer>
								${App.FormFields.submit_tag(App.FormFields.icon("save")+" "+__("Save"),{onclick:"App.dialogOf(this).execute()"})}
								${App.FormFields.cancel_dialog_tag(__("Cancel"))}
							</footer>
						</form>
					`);const o=dijit.byId("filterDlg_actionSelect").attr("value",i.action_id);t.toggleParam(o)});t.show()},selectRules:function(e){Lists.select("filterDlg_Matches",e)},selectActions:function(e){Lists.select("filterDlg_Actions",e)},onRuleClicked:function(e){const l=e.closest("li"),t=l.querySelector('input[name="rule[]"]').value;this.editRule(l,t)},onActionClicked:function(e){const l=e.closest("li"),t=l.querySelector('input[name="action[]"]').value;this.editAction(l,t)},removeFilter:function(){const e=__("Remove filter?");if(confirm(e)){this.hide(),Notify.progress("Removing filter...");const l={op:"Pref_Filters",method:"remove",ids:this.attr("value").id};xhr.post("backend.php",l,()=>{const t=dijit.byId("filterTree");t&&t.reload()})}},addAction:function(){this.editAction()},addRule:function(){this.editRule()},deleteAction:function(){App.findAll("#filterDlg_Actions li[class*=Selected]").forEach(function(e){e.parentNode.removeChild(e)})},deleteRule:function(){App.findAll("#filterDlg_Matches li[class*=Selected]").forEach(function(e){e.parentNode.removeChild(e)})},execute:function(){this.validate()&&(Notify.progress("Saving data...",!0),xhr.post("backend.php",this.attr("value"),()=>{n.hide(),Notify.close();const e=dijit.byId("filterTree");e&&e.reload()}))},content:__("Loading, please wait...")}),p=dojo.connect(n,"onShow",function(){dojo.disconnect(p),xhr.json("backend.php",{op:"Pref_Filters",method:"edit",id:c},function(e){n.filter_info=e;const l={enabled:[e.enabled,__("Enabled")],match_any_rule:[e.match_any_rule,__("Match any rule")],inverse:[e.inverse,__("Inverse matching")]};if(n.attr("content",`
					<form onsubmit='return false'>

						${App.FormFields.hidden_tag("op","Pref_Filters")}
						${App.FormFields.hidden_tag("id",c)}
						${App.FormFields.hidden_tag("method",c?"editSave":"add")}
						${App.FormFields.hidden_tag("csrf_token",App.getInitParam("csrf_token"))}

						<section class="horizontal">
							<input required="true" dojoType="dijit.form.ValidationTextBox" style="width : 100%"
								placeholder="${__("Title")}" name="title" value="${App.escapeHtml(e.title)}">
						</section>

						<div dojoType="dijit.layout.TabContainer" style="height : 300px">
							<div dojoType="dijit.layout.ContentPane" title="${__("Match")}">
								<div style="padding : 0" dojoType="dijit.layout.BorderContainer" gutters="false">
									<div dojoType="fox.Toolbar" region="top">
										<div dojoType="fox.form.DropDownButton">
											<span>${__("Select")}</span>
											<div dojoType="dijit.Menu" style="display: none;">
												<!-- can"t use App.dialogOf() here because DropDownButton is not a child of the Dialog -->
												<div onclick="dijit.byId('filterEditDlg').selectRules(true)"
													dojoType="dijit.MenuItem">${__("All")}</div>
												<div onclick="dijit.byId('filterEditDlg').selectRules(false)"
													dojoType="dijit.MenuItem">${__("None")}</div>
											</div>
										</div>
										<button dojoType="dijit.form.Button" onclick="App.dialogOf(this).addRule()">
											${__("Add")}
										</button>
										<button dojoType="dijit.form.Button" onclick="App.dialogOf(this).deleteRule()">
											${__("Delete")}
										</button>
									</div>
									<div dojoType="dijit.layout.ContentPane" region="center">
										<ul id="filterDlg_Matches">
											${e.rules.map(t=>`
												<li class='rule'>
													${App.FormFields.checkbox_tag("",!1,"",{onclick:"Lists.onRowChecked(this)"})}
													<span class='name' onclick='App.dialogOf(this).onRuleClicked(this)'>${t.name}</span>
													<span class='payload'>${App.FormFields.hidden_tag("rule[]",JSON.stringify(t))}</span>
												</li>
											`).join("")}
										</ul>
									</div>
								</div>
							</div>
							<div dojoType="dijit.layout.ContentPane" title="${__("Apply actions")}">
								<div style="padding : 0" dojoType="dijit.layout.BorderContainer" gutters="false">
									<div dojoType="fox.Toolbar" region="top">
										<div dojoType="fox.form.DropDownButton">
											<span>${__("Select")}</span>
											<div dojoType="dijit.Menu" style="display: none">
												<div onclick="dijit.byId('filterEditDlg').selectActions(true)"
													dojoType="dijit.MenuItem">${__("All")}</div>
												<div onclick="dijit.byId('filterEditDlg').selectActions(false)"
													dojoType="dijit.MenuItem">${__("None")}</div>
												</div>
											</div>
										<button dojoType="dijit.form.Button" onclick="App.dialogOf(this).addAction()">
											${__("Add")}
										</button>
										<button dojoType="dijit.form.Button" onclick="App.dialogOf(this).deleteAction()">
											${__("Delete")}
										</button>
									</div>
									<div dojoType="dijit.layout.ContentPane" region="center">
										<ul id="filterDlg_Actions">
											${e.actions.map(t=>`
											<li class='rule'>
												${App.FormFields.checkbox_tag("",!1,"",{onclick:"Lists.onRowChecked(this)"})}
												<span class='name' onclick='App.dialogOf(this).onActionClicked(this)'>${App.escapeHtml(t.name)}</span>
												<span class='payload'>${App.FormFields.hidden_tag("action[]",JSON.stringify(t))}</span>
											</li>
											`).join("")}
										</ul>
									</div>
								</div>
							</div>
						</div>

						<section class="horizontal">
							${Object.keys(l).map(t=>`
								<fieldset class='narrow'>
									<label class="checkbox">
										${App.FormFields.checkbox_tag(t,l[t][0])}
										${l[t][1]}
									</label>
								</fieldset>
								`).join("")}
						</section>

						<footer>
							${c?`
								${App.FormFields.button_tag(App.FormFields.icon("delete")+" "+__("Remove"),"",{class:"pull-left alt-danger",onclick:"App.dialogOf(this).removeFilter()"})}
								${App.FormFields.button_tag(App.FormFields.icon("check_circle")+" "+__("Test"),"",{class:"alt-info",onclick:"App.dialogOf(this).test()"})}
								${App.FormFields.submit_tag(App.FormFields.icon("save")+" "+__("Save"),{onclick:"App.dialogOf(this).execute()"})}
								${App.FormFields.cancel_dialog_tag(__("Cancel"))}
							`:`
								${App.FormFields.button_tag(App.FormFields.icon("check_circle")+" "+__("Test"),"",{class:"alt-info",onclick:"App.dialogOf(this).test()"})}
								${App.FormFields.submit_tag(App.FormFields.icon("add")+" "+__("Create"),{onclick:"App.dialogOf(this).execute()"})}
								${App.FormFields.cancel_dialog_tag(__("Cancel"))}
							`}
						</footer>
					</form>
				`),!App.isPrefs()){const t=App.getSelectedText();if(t!=""){const s=Feeds.activeIsCat()?"CAT:"+parseInt(Feeds.getActive()):Feeds.getActive(),i={reg_exp:t,feed_id:[s],filter_type:1};n.editRule(null,dojo.toJson(i))}else{const s={op:"Article",method:"getmetadatabyid",id:Article.getActive()};xhr.json("backend.php",s,i=>{let o;if(i&&i.title&&(o=i.title),o||Feeds.getActive()||Feeds.activeIsCat()){console.log(o+" "+Feeds.getActive());const d=Feeds.activeIsCat()?"CAT:"+parseInt(Feeds.getActive()):Feeds.getActive(),r={reg_exp:o,feed_id:[d],filter_type:1};n.editRule(null,dojo.toJson(r))}})}}})});n.show()}}
