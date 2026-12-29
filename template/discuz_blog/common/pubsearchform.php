<?php exit;?>
<div id="ais-wrapper" style="display: none;">
	<main id="ais-main">
		<div id="algolia-attribution" style="width: max-content; max-width: 100%; margin: 12px 0 12px auto;"></div>
		<div id="algolia-hits"></div>
		<div id="algolia-pagination"></div>
	</main>
	<aside id="ais-facets">
		<div id="ais-clear-refinements"></div>
		<div>
			<h3 class="widgettitle">{lang tag}</h3>
			<section class="ais-facets" id="facet-keywords"></section>
		</div>
		<div>
			<h3 class="widgettitle">{lang author}</h3>
			<section class="ais-facets" id="facet-author"></section>
		</div>
		<div>
			<h3 class="widgettitle">{lang forum}</h3>
			<section class="ais-facets" id="facet-forum"></section>
		</div>
		<div>
			<h3 class="widgettitle">{lang replies}</h3>
			<section class="ais-facets" id="facet-totalposts"></section>
		</div>
	</aside>
</div>
<script type="module">
import { initSearch } from "/static/js/algolia-search.js?{VERHASH}";
initSearch({search:"{lang search}", no_results:"{lang no_results}", less:"{lang less}", more:"{lang more}", replies:"{lang replies}"},{
<!--{eval loadcache('forums');}-->
<!--{loop $_G['cache']['forums'] $value}-->
	<!--{if $value['type'] == 'sub' || $value['type'] == 'forum'}-->
		$value[fid]:'$value[name]',
	<!--{/if}-->
<!--{/loop}-->
},{
	showReset: true,
	showSubmit: true,
	hideSubmitWhenHasQuery: true,
	submitClassName: 'search-icon',
	stripSubmitIcon: true,
	stripResetIcon: true,
	submitAttributes: {
		name: 'searchsubmit',
		sc: '1',
		value: 'true'
	}
})
</script>
