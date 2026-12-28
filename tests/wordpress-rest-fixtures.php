<?php
require '/wordpress/wp-load.php';
if (strpos(home_url(), 'wpsandbox.wordpress.net/scope:') === false || !class_exists('OW_Plant_Search')) throw new Exception('Run only in an isolated WordPress Playground with the plugin active.');
if (OW_Plant_Search::key() !== '' || OW_Plant_Search::trefle_token() !== '') throw new Exception('This fixture requires a credential-free stage.');
$original = get_option('owpn_settings'); $captured = []; $checks = []; $tests = []; $tag = 'fixture-' . bin2hex(random_bytes(4));
$settings = ['key'=>'fixture-plantnet-not-a-real-key','trefle_token'=>'fixture-trefle-not-a-real-token','public'=>1,'photos'=>1,'limit'=>400];
$opt = function() use (&$settings) { return $settings; }; add_filter('pre_option_owpn_settings',$opt);
$_SERVER['REMOTE_ADDR'] = '192.0.2.99';
$locale_map = function() {return ['en'=>'en','he'=>'he','fr'=>'fr','zh-cn'=>'zh-CN'];}; add_filter('pre_transient_owpn_languages_v150',$locale_map);
$mock = function($pre,$args,$url) use (&$captured,$tag,$settings) {
  $parts=wp_parse_url($url); parse_str($parts['query'] ?? '',$q); $host=$parts['host'] ?? ''; $path=$parts['path'] ?? ''; $status=200; $body=[];
  $captured[]=['host'=>$host,'path'=>$path,'lang'=>$q['lang'] ?? $q['locale'] ?? $q['lllang'] ?? '', 'page'=>$q['page'] ?? '', 'size'=>$q['pageSize'] ?? $q['per_page'] ?? ''];
  if ($host==='my-api.plantnet.org' && ($q['api-key']??'')===$settings['key'] && !isset($q['token'])) {
    if (($q['prefix']??'')===$tag.'-denied') {$status=403;}
    elseif (($q['prefix']??'')===$tag.'-quota') {$status=429;}
    elseif (str_ends_with($path,'/species')) {
      $page=(int)($q['page']??1); $limit=$page===1?(int)$q['pageSize']:1;
      for($i=0;$i<$limit;$i++){ $n=($page-1)*20+$i+1; $body[]=['scientificNameWithoutAuthor'=>'Fixture '.$tag.' '.$n,'scientificName'=>'Fixture '.$tag.' '.$n.' L.','commonNames'=>[($q['lang']==='fr'?'Nom de test ':($q['lang']==='he'?'שם בדיקה ':'Test name ')).$n],'genus'=>'Fixture','family'=>'Fixtureaceae']; }
    } elseif ($path==='/v2/projects') {$body=[['id'=>'k-world-flora','title'=>'World flora'],['id'=>'test-flora-'.$tag,'title'=>'Test flora']];}
    else {$status=400;}
  } elseif ($host==='trefle.io' && ($q['token']??'')===$settings['trefle_token'] && !isset($q['api-key'])) {
    if (($q['q']??'')===$tag.'-denied') {$status=401;}
    elseif (($q['q']??'')===$tag.'-quota') {$status=429;}
    else { $page=(int)$q['page']; $size=(int)$q['per_page']; $rows=[]; $count=$page===1?$size:1;
      for($i=0;$i<$count;$i++){ $n=($page-1)*20+$i+1; $rows[]=['id'=>900000+$n,'scientific_name'=>'Fixture '.$tag.' '.$n,'slug'=>'fixture-'.$tag.'-'.$n,'common_name'=>'Test name '.$n,'genus'=>'Fixture','family'=>'Fixtureaceae','image_url'=>'https://images.example.invalid/unverified.jpg']; }
      $body=['data'=>$rows,'links'=>['next'=>$page===1?'/api/v1/plants/search?page=2':null],'meta'=>['total'=>21,'per_page'=>$size]];
    }
  } elseif ($host==='api.inaturalist.org' && $path==='/v1/observations' && !isset($q['api-key'],$q['token']) && !isset($q['api-key']) && !isset($q['token'])) {
    $name=$q['taxon_name']; $body=['results'=>[['taxon'=>['name'=>$name,'iconic_taxon_name'=>'Plantae','preferred_common_name'=>$q['locale']==='he'?'שם מקומי לבדיקה':'Test local name'],'photos'=>[['id'=>123,'license_code'=>'cc-by','attribution'=>'Fixture photographer','url'=>'https://static.inaturalist.org/photos/123/square.jpg'],['id'=>124,'license_code'=>'cc-by','attribution'=>'Wrong host','url'=>'https://example.invalid/image.jpg'],['id'=>125,'license_code'=>'all-rights-reserved','attribution'=>'Not reusable','url'=>'https://static.inaturalist.org/photos/125/square.jpg']]]]];
  } elseif ($host==='en.wikipedia.org' && $path==='/w/api.php' && !isset($q['api-key']) && !isset($q['token'])) {
    $pages=[]; foreach(explode('|',$q['titles']) as $i=>$name){$page=['pageid'=>100+$i,'ns'=>0,'title'=>$name,'fullurl'=>'https://en.wikipedia.org/wiki/'.rawurlencode($name)]; if($i===0 && ($q['lllang']??'')==='he') $page['langlinks']=[['lang'=>'he','url'=>'https://he.wikipedia.org/wiki/'.rawurlencode('בדיקה'),'title'=>'בדיקה']]; if($i===2) $page['pageprops']=['disambiguation'=>'']; $pages[]=$page; } $body=['query'=>['pages'=>$pages]];
  } else {return new WP_Error('fixture_blocked','Fixture blocked unexpected outbound request.');}
  return ['headers'=>[],'body'=>wp_json_encode($body),'response'=>['code'=>$status,'message'=>'Fixture'],'cookies'=>[],'filename'=>null];
}; add_filter('pre_http_request',$mock,PHP_INT_MAX,3);
$call = function($route,$params=[]) { $r=new WP_REST_Request('POST','/owpn/v1/'.$route); $r->set_body_params($params); $response=rest_do_request($r); return ['status'=>$response->get_status(),'data'=>$response->get_data()]; };
$assert=function($label,$pass,$details='')use(&$checks){$checks[]=['check'=>$label,'pass'=>(bool)$pass,'details'=>$details];};
try {
 $p1=$call('search',['q'=>$tag,'lang'=>'fr','project'=>'all','page'=>1,'size'=>20]); $p2=$call('search',['q'=>$tag,'lang'=>'fr','project'=>'all','page'=>2,'size'=>20]);
 $assert('Pl@ntNet localized names and 20 + 1 pages',$p1['status']===200 && count($p1['data']['items']??[])===20 && ($p1['data']['more']??false) && ($p1['data']['items'][0]['names'][0]??'')==='Nom de test 1' && $p2['status']===200 && count($p2['data']['items']??[])===1 && $p2['data']['items'][0]['name']!==$p1['data']['items'][0]['name'] && !$p2['data']['more'],[$p1['status'],$p2['status']]);
 $fb=$call('search',['q'=>$tag.'-fallback','lang'=>'ja','project'=>'all','page'=>1,'size'=>20]); $assert('Pl@ntNet unsupported language English fallback',$fb['status']===200&&($fb['data']['languageFallback']??false)&&($fb['data']['nameLanguage']??'')==='en',$fb['status']);
 $zh=$call('search',['q'=>$tag.'-zh','lang'=>'zh','project'=>'all','page'=>1,'size'=>20]); $assert('Pl@ntNet Chinese provider locale alias',$zh['status']===200&&($zh['data']['nameLanguage']??'')==='zh-CN',$zh['status']);
 $a=$call('search',['q'=>$tag.'-denied','lang'=>'en','project'=>'all']); $b=$call('search',['q'=>$tag.'-quota','lang'=>'en','project'=>'all']); $assert('Pl@ntNet rejects credentials and quota safely',$a['status']===503&&$b['status']===429,[$a['status'],$b['status']]);
 $t1=$call('trefle',['q'=>$tag,'lang'=>'he','page'=>1,'size'=>20]); $t2=$call('trefle',['q'=>$tag,'lang'=>'he','page'=>2,'size'=>20]); $assert('Trefle 20 + 1 pages with separate English catalog name',$t1['status']===200 && count($t1['data']['items']??[])===20 && ($t1['data']['more']??false) && ($t1['data']['items'][0]['names'][0]??'')==='Test name 1' && $t2['status']===200 && count($t2['data']['items']??[])===1 && $t2['data']['items'][0]['trefleId']!==$t1['data']['items'][0]['trefleId'] && !$t2['data']['more'],[$t1['status'],$t2['status']]);
 $assert('Unverified Trefle image excluded',($t1['data']['items'][0]['images']??null)===[]);
 $ta=$call('trefle',['q'=>$tag.'-denied','page'=>1,'size'=>20]); $tb=$call('trefle',['q'=>$tag.'-quota','page'=>1,'size'=>20]); $tc=$call('trefle',['q'=>$tag,'page'=>2501,'size'=>20]); $assert('Trefle credential, rate limit, pagination cap',$ta['status']===503&&$tb['status']===429&&$tc['status']===400,[$ta['status'],$tb['status'],$tc['status']]);
 if($t1['status']===200){ $item=$t1['data']['items'][0]; $photo=$call('photo',['name'=>$item['name'],'token'=>$item['photoToken'],'lang'=>'he']); $assert('iNaturalist exact-species localized name and licensed photo',$photo['status']===200&&($photo['data']['namePreference']??'')==='he'&&($photo['data']['preferredName']??'')==='שם מקומי לבדיקה'&&count($photo['data']['images']??[])===1,$photo['status']);
   $entries=[];for($i=0;$i<3;$i++){$r=$t1['data']['items'][$i];$entries[]=['name'=>$r['name'],'token'=>$r['photoToken']];} $wiki=$call('wiki',['entries'=>wp_json_encode($entries),'lang'=>'he']); $items=$wiki['data']['items']??[];
   $assert('Wikipedia localized article, English fallback, disambiguation rejected',$wiki['status']===200&&count($items)===3&&$items[0]['language']==='he'&&$items[1]['language']==='en'&&$items[2]['url']==='',$wiki['status']); }
 $bad=$call('photo',['name'=>'Fixture','token'=>str_repeat('0',64),'lang'=>'he']); $assert('Invalid photo lookup token denied',$bad['status']===400,$bad['status']);
 $consent=$call('identify',['lang'=>'he','consent'=>'no']);$assert('Photo identification without consent denied',$consent['status']===400,$consent['status']);
 $settings['public']=0; wp_set_current_user(0);$private=$call('search',['q'=>$tag]);$assert('Anonymous access denied when public access disabled',$private['status']===403,$private['status']);
 foreach($checks as $check) echo ($check['pass']?'PASS ':'FAIL ').$check['check'].' '.wp_json_encode($check['details']).PHP_EOL;
 echo 'Requests intercepted: '.count($captured).PHP_EOL;
} finally { remove_filter('pre_http_request',$mock,PHP_INT_MAX);remove_filter('pre_option_owpn_settings',$opt);remove_filter('pre_transient_owpn_languages_v150',$locale_map); }
echo 'Original stored options unchanged: '.(get_option('owpn_settings')===$original?'yes':'no').PHP_EOL;
if(count(array_filter($checks,function($x){return !$x['pass'];}))) exit(1);
