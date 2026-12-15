<?php exit('Access Denied');?>
<!DOCTYPE html>
<html lang="{echo lang_attr();}">
<head>
	<title>$title</title>
	<meta charset="$charset">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="renderer" content="webkit">
	<meta name="color-scheme" content="light dark">
	<link href="{$staticurl}image/admincp/minireset.css?{$_G['style']['verhash']}" rel="stylesheet">
	<link href="{$staticurl}image/admincp/admincppage.css?{$_G['style']['verhash']}" rel="stylesheet">
	<!--{if $_G['style']['admin_color']}-->
	<style>
	:root {
		--root-base-value: {echo $_G['adminColor']['--root-base-value'] ?? '21,91,213'};
		--root-base: rgb(var(--root-base-value));
		--admincp-color: $_G['style']['admin_color'];
		--admincp-ahover: var(--admincp-color);
		--admincp-ahot: $_G['style']['admin_color'];
	}
	.btn:hover { text-decoration: none; background-color:$_G['style']['admin_color'];}
	</style>	
	<!--{/if}-->
	$pagecss
</head>
<body{if in_array($_G['cookie']['darkmode'] ?? '', ['d', 'da'], true)} class="st-d"{/if}>
<script type="text/JavaScript">
	var admincpfilename = {echo json_encode($basescript)}, IMGDIR = {echo json_encode($IMGDIR)}, STYLEID = {echo json_encode($STYLEID)}, VERHASH = {echo json_encode($VERHASH)}, IN_ADMINCP = true, ISFRAME = {echo !empty($frame) ? 1 : 0}, STATICURL = 'static/', SITEURL = {echo json_encode($_G['siteurl'])}, JSCACHEPATH = {echo json_encode($_G['setting']['jscachepath'])}, JSPATH = {echo json_encode($_G['setting']['jspath'])}, cookiepre = {echo json_encode($_G['config']['cookie']['cookiepre'])}, cookiedomain = {echo json_encode($_G['config']['cookie']['cookiedomain'])}, cookiepath = {echo json_encode($_G['config']['cookie']['cookiepath'])};
</script>
<script src="{echo $_G['setting']['jscachepath'] ?: 'data/cache/';}lang_{echo currentlang();}.js?{$_G['style']['verhash']}"></script>
<script src="{$_G['setting']['jspath']}common.js?{$_G['style']['verhash']}"></script>
<script src="{$_G['setting']['jspath']}admincp.js?{$_G['style']['verhash']}"></script>
<script>showretheader({echo json_encode($title)}, {echo json_encode(ADMINSCRIPT.'?frames=yes&action=index&js=yes')});</script>
<div id="append_parent"></div><div id="ajaxwaitid"></div>
<div class="container" id="cpcontainer">
