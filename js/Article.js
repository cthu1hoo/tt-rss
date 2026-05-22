"use strict";class Article{static _scroll_reset_timeout=!1;static getScoreClass(e){return e>500?"score-high":e>0?"score-half-high":e<-100?"score-low":e<0?"score-half-low":"score-neutral"}static getScorePic(e){return e>500||e>0?"trending_up":e<0?"trending_down":"trending_neutral"}static selectionSetScore(){const e=Headlines.getSelected();if(e.length>0){const t=prompt(__("Please enter new score for selected articles:"));isNaN(parseInt(t))||e.forEach(i=>{const s=App.byId(`RROW-${i}`);if(s){s.setAttribute("data-score",t);const a=s.querySelector(".icon-score");a.innerHTML=this.getScorePic(t),a.setAttribute("title",t),["score-low","score-high","score-half-low","score-half-high","score-neutral"].forEach(function(o){s.hasClassName(o)&&s.removeClassName(o)}),s.addClassName(this.getScoreClass(t))}})}else alert(__("No articles selected."))}static setScore(e,t){const i=t.closest("div[id*=RROW]");if(i){const s=i.getAttribute("data-score"),a=prompt(__("Please enter new score for this article:"),s);if(!isNaN(parseInt(a))){i.setAttribute("data-score",a);const o=i.querySelector(".icon-score");o.innerHTML=this.getScorePic(a),o.setAttribute("title",a),["score-low","score-high","score-half-low","score-half-high","score-neutral"].forEach(function(n){i.hasClassName(n)&&i.removeClassName(n)}),i.addClassName(this.getScoreClass(a))}}}static popupOpenUrl(e){const t=window.open("");t.opener=null,t.location=e}static cdmToggleGridSpan(e){const t=App.byId(`RROW-${e}`);t&&(t.toggleClassName("grid-span-row"),this.setActive(e),this.cdmMoveToId(e))}static cdmUnsetActive(e){const t=App.byId(`RROW-${this.getActive()}`);if(t)return t.removeClassName("active"),e&&e.stopPropagation(),!1}static close(){dijit.byId("content-insert")&&dijit.byId("headlines-wrap-inner").removeChild(dijit.byId("content-insert")),this.setActive(0)}static displayUrl(e){const t=Headlines.objectById(e);t.link?prompt(__("Article URL:"),t.link):alert(__("No URL could be displayed for this article."))}static openInNewWindow(e){App.postOpenWindow("backend.php",{op:"Article",method:"redirect",id:e,csrf_token:__csrf_token}),Headlines.toggleUnread(e,0)}static renderNote(e,t){return`<div class="article-note" data-note-for="${e}" style="display : ${t?"":"none"}">
				${App.FormFields.icon("note")} <div onclick class='body'>${t?App.escapeHtml(t):""}</div>
			</div>`}static renderTags(e,t){return`<span class="tags" title="${t.join(", ")}" data-tags-for="${e}">
			${t.length>0?t.map(i=>`
				<a href="#" onclick="Feeds.open({feed: '${i.trim()}'})" class="tag">${i}</a>`).join(", "):`${__("no tags")}`}</span>`}static renderLabels(e,t){return`<span class="labels" data-labels-for="${e}">
			${t.map(i=>`
				<a href="#" class="label" data-label-id="${i[0]}"
					style="color : ${i[2]}; background-color : ${i[3]}"
					onclick="event.stopPropagation(); Feeds.open({feed:'${i[0]}'})">
						${App.escapeHtml(i[1])}
				</a>`).join("")}
		</span>`}static renderEnclosures(e){return`
				${e.formatted}
				${e.can_inline?`<div class='attachments-inline'>
						${e.entries.map(t=>e.inline_text_only?`<p>
									<a target="_blank" href="${App.escapeHtml(t.content_url)}"
										title="${App.escapeHtml(t.content_url)}"
										rel="noopener noreferrer">${App.escapeHtml(t.title?t.title:t.content_url)}</a>
									</p>`:t.content_type&&t.content_type.indexOf("image/")!=-1?t.collapse?`<p>
											<details>
												<summary>
													<a target="_blank" href="${App.escapeHtml(t.content_url)}"
														title="${App.escapeHtml(t.content_url)}"
														rel="noopener noreferrer">${App.escapeHtml(t.title?t.title:t.content_url)}</a>
												</summary>
												<img loading="lazy"
													width="${t.width?t.width:""}"
													height="${t.height?t.height:""}"
													src="${App.escapeHtml(t.content_url)}"
													title="${App.escapeHtml(t.title?t.title:t.content_url)}"/>
											</details>
										</p>`:`<p>
											<img loading="lazy"
												width="${t.width?t.width:""}"
												height="${t.height?t.height:""}"
												src="${App.escapeHtml(t.content_url)}"
												title="${App.escapeHtml(t.title?t.title:t.content_url)}"/>
										</p>`:t.content_type&&t.content_type.indexOf("audio/")!=-1&&App.audioCanPlay(t.content_type)?`<p class='inline-player' title="${App.escapeHtml(t.content_url)}">
										<audio preload="none" controls="controls">
											<source type="${App.escapeHtml(t.content_type)}" src="${App.escapeHtml(t.content_url)}"/>
										</audio>
									</p>
									`:`<p>
										<a target="_blank" href="${App.escapeHtml(t.content_url)}"
											title="${App.escapeHtml(t.content_url)}"
											rel="noopener noreferrer">${App.escapeHtml(t.title?t.title:t.content_url)}</a>
										</p>`).join("")}
					</div>`:""}
			${e.entries.length>0?`<div class="attachments" dojoType="fox.form.DropDownButton">
					<span>${__("Attachments")}</span>
					<div dojoType="dijit.Menu" style="display: none">
					${e.entries.map(t=>`
							<div onclick='Article.popupOpenUrl("${App.escapeHtml(t.content_url)}")'
								title="${App.escapeHtml(t.title?t.title:t.content_url)}" dojoType="dijit.MenuItem">
									${t.title?t.title:t.filename}
							</div>
						`).join("")}
					</div>
				</div>`:""}
			`}static render(e){App.cleanupMemory("content-insert"),dijit.byId("headlines-wrap-inner").addChild(dijit.byId("content-insert"));const t=dijit.byId("content-insert");try{t.domNode.scrollTop=0}catch{}t.attr("content",e),PluginHost.run(PluginHost.HOOK_ARTICLE_RENDERED,t.domNode);try{t.focus()}catch{}}static formatComments(e){let t="";if(e.comments||e.num_comments>0){let i=__("comments");e.num_comments>0&&(i=e.num_comments+" "+ngettext("comment","comments",e.num_comments)),t=`<a target="_blank" rel="noopener noreferrer" href="${App.escapeHtml(e.comments?e.comments:e.link)}">(${i})</a>`}return t}static unpack(e){if(e.getAttribute("data-is-packed")=="1"){console.log("unpacking: "+e.id);const t=e.querySelector(".content-inner");t.innerHTML=e.getAttribute("data-content").trim()+e.getAttribute("data-rendered-enclosures").trim(),dojo.parser.parse(t),t.textContent.length==0&&(t.innerHTML+="&nbsp;"),App.isCombinedMode()&&App.byId("main").hasClassName("expandable")&&e.setAttribute("data-content-original",e.getAttribute("data-content")),e.setAttribute("data-is-packed","0"),PluginHost.run(PluginHost.HOOK_ARTICLE_RENDERED_CDM,e)}}static pack(e){if(e.getAttribute("data-is-packed")!="1"){console.log("packing",e.id),e.setAttribute("data-is-packed","1");const t=e.querySelector(".content-inner");t&&(t.innerHTML=`<div class="text-center text-muted">
					${__("Loading, please wait...")}
				</div>`)}}static view(e,t){if(this.setActive(e),Headlines.scrollToArticleId(e),!t){const i=Headlines.objectById(e);if(i){const s=this.formatComments(i),a=`<div class="post post-${i.id}" data-article-id="${i.id}">
					<div class="header">
						<div class="row">
							<div class="title"><a target="_blank" rel="noopener noreferrer"
								title="${App.escapeHtml(i.title)}"
								href="${App.escapeHtml(i.link)}">${i.title}</a></div>
							<div class="date">${i.updated_long}</div>
						</div>
						<div class="row">
							<div class="buttons left">${i.buttons_left}</div>
							<div class="comments">${s}</div>
							<div class="author">${i.author}</div>
							<i class="material-icons">label_outline</i>
							${this.renderTags(i.id,i.tags)}
							&nbsp;<a title="${__("Edit tags for this article")}" href="#"
								onclick="Article.editTags(${i.id})">(+)</a>
							<div class="buttons right">${i.buttons}</div>
						</div>
					</div>
					${this.renderNote(i.id,i.note)}
					<div class="content" lang="${i.lang?i.lang:"en"}">
						${i.content}
						${this.renderEnclosures(i.enclosures)}
					</div>
					</div>`;Headlines.toggleUnread(e,0),this.render(a)}}return!1}static autocompleteInject(e,t){const i=App.byId(t);i&&(i.value=i.value.split(",").slice(0,-1).map(s=>s.trim()).concat([e.innerText]).join(", ")+", ",i.focus())}static editTags(e){const t=new fox.SingleUseDialog({title:__("Article tags"),content:`
				${App.FormFields.hidden_tag("id",e.toString())}
				${App.FormFields.hidden_tag("op","Article")}
				${App.FormFields.hidden_tag("method","setArticleTags")}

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
						${__("Save")}
					</button>
					<button dojoType='dijit.form.Button' onclick='App.dialogOf(this).hide()'>
						${__("Cancel")}
					</button>
				</footer>
			`,execute:function(){this.validate()&&(Notify.progress("Saving article tags...",!0),xhr.json("backend.php",this.attr("value"),s=>{try{Notify.close(),t.hide(),Headlines.onTagsUpdated(s)}catch(a){App.Error.report(a)}}))}}),i=dojo.connect(t,"onShow",function(){dojo.disconnect(i),xhr.json("backend.php",{op:"Article",method:"printArticleTags",id:e},s=>{dijit.getEnclosingWidget(App.byId("tags_str")).attr("value",s.tags.join(", ")).attr("disabled",!1),App.byId("tags_str").onkeyup=a=>{const o=a.target.value.split(",").pop().trim();xhr.json("backend.php",{op:"Article",method:"completeTags",search:o},n=>{App.byId("tags_choices").innerHTML=`${n.map(r=>`<a href="#" onclick="Article.autocompleteInject(this, 'tags_str')">${r}</a>`).join(", ")}`})}})});t.show()}static cdmMoveToId(e,t={}){const i=t.force_to_top||!1,s=App.byId("headlines-frame"),a=App.byId(`RROW-${e}`);if(s&&a){const o=parseInt(window.getComputedStyle(s).gridGap)||0;(i||!App.Scrollable.fitsInContainer(a,s))&&(s.scrollTop=a.offsetTop-o)}}static setActive(e){if(e!=this.getActive()){console.log("setActive",e,"was",this.getActive()),App.findAll("div[id*=RROW][class*=active]").forEach(i=>{i.removeClassName("active"),App.isCombinedMode()&&!App.getInitParam("cdm_expanded")&&this.pack(i)});const t=App.byId(`RROW-${e}`);t&&(this.unpack(t),t.removeClassName("Unread"),t.addClassName("active"),PluginHost.run(PluginHost.HOOK_ARTICLE_SET_ACTIVE,t.getAttribute("data-article-id")))}}static getActive(){const e=document.querySelector("#headlines-frame > div[id*=RROW][class*=active]");return e?e.getAttribute("data-article-id"):0}static scrollByPages(e){App.Scrollable.scrollByPages(App.byId("content-insert"),e)}static scroll(e){App.Scrollable.scroll(App.byId("content-insert"),e)}static mouseIn(e){this.post_under_pointer=e}static mouseOut(){this.post_under_pointer=!1}static getUnderPointer(){return this.post_under_pointer}}
