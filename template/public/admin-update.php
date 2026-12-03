<?php
/* 后台在线更新：检查 manifest、校验安装包、备份并覆盖更新 */
if(!defined('IN_CRONLITE'))exit();
$title="版本更新";
include_once(TEMPLATE_ROOT."head.php");

if($isadmin!=1){
	showmsg('后台管理登录失败。请以管理员身份 <a href="index.php?mod=login">重新登录</a>！',3);
	include(ROOT.'includes/foot.php');
	echo '</div></div></body></html>';
	exit;
}

function wj_update_http($url,$tofile=null){
	if(!preg_match('#^https?://#i',$url))return array(false,'仅支持 http/https 地址');
	if(!function_exists('curl_init'))return array(false,'服务器未安装 curl');
	$ch=curl_init($url);
	curl_setopt($ch,CURLOPT_RETURNTRANSFER,$tofile===null);
	curl_setopt($ch,CURLOPT_FOLLOWLOCATION,true);
	curl_setopt($ch,CURLOPT_MAXREDIRS,5);
	curl_setopt($ch,CURLOPT_CONNECTTIMEOUT,10);
	curl_setopt($ch,CURLOPT_TIMEOUT,60);
	curl_setopt($ch,CURLOPT_MAXFILESIZE,80*1024*1024);
	curl_setopt($ch,CURLOPT_SSL_VERIFYPEER,true);
	curl_setopt($ch,CURLOPT_SSL_VERIFYHOST,2);
	$ca=ini_get('curl.cainfo');
	if(!$ca)$ca=ini_get('openssl.cafile');
	if(!$ca){
		$home=getenv('HOME');if(!$home)$home=isset($_SERVER['HOME'])?$_SERVER['HOME']:'';
		foreach(array($home.'/Library/Python','/usr/local/lib','/usr/lib') as $base){
			$hits=glob($base.'/*/lib/python/site-packages/certifi/cacert.pem');
			if(!$hits)$hits=glob($base.'/python*/site-packages/certifi/cacert.pem');
			if($hits&&is_file($hits[0])){$ca=$hits[0];break;}
		}
	}
	if(!$ca){
		$cands=array('/etc/ssl/cert.pem','/etc/ssl/certs/ca-certificates.crt','/etc/pki/tls/certs/ca-bundle.crt','/usr/local/etc/openssl/cert.pem');
		foreach($cands as $f){ if(is_file($f)&&@openssl_x509_read(file_get_contents($f))!==false){$ca=$f;break;} }
	}
	if($ca&&is_file($ca))curl_setopt($ch,CURLOPT_CAINFO,$ca);
	curl_setopt($ch,CURLOPT_USERAGENT,'Caihong-Uptime-Updater/1.0');
	curl_setopt($ch,CURLOPT_HTTPHEADER,array('Accept: application/vnd.github+json'));
	if($tofile!==null){
		$fp=@fopen($tofile,'wb');
		if(!$fp){curl_close($ch);return array(false,'无法写入临时文件');}
		curl_setopt($ch,CURLOPT_FILE,$fp);
	}
	$ok=curl_exec($ch);
	$code=intval(curl_getinfo($ch,CURLINFO_HTTP_CODE));
	$err=curl_error($ch);
	curl_close($ch);
	if($tofile!==null)fclose($fp);
	if($ok===false)return array(false,'网络请求失败：'.$err);
	if($code<200||$code>=300)return array(false,'更新源返回 HTTP '.$code);
	return array(true,$tofile===null?$ok:true);
}

function wj_update_version_num($v){
	$v=ltrim(trim((string)$v),'vV');
	if(preg_match('/^\d+$/',$v))return intval($v);
	$p=explode('.',$v);
	$major=isset($p[0])?intval($p[0]):0;
	$minor=isset($p[1])?intval($p[1]):0;
	$patch=isset($p[2])?intval($p[2]):0;
	return $major*1000+$minor*10+$patch;
}

function wj_update_fetch_manifest($url){
	list($http_ok,$r)=wj_update_http($url);
	if(!$http_ok)return array(false,$r,null);
	if(strlen($r)>2*1024*1024)return array(false,'发布信息过大',null);
	$data=json_decode($r,true);
	if(!is_array($data))return array(false,'更新源不是有效 JSON',null);
	if(isset($data['message'])&&!isset($data['tag_name']))return array(false,'GitHub API：'.(string)$data['message'],null);

	// GitHub Releases API：取最新 release 的 tag、zip 资产与说明
	if(isset($data['tag_name'])){
		$m=array(
			'version'=>(string)$data['tag_name'],
			'name'=>(string)(isset($data['name'])&&$data['name']!==''?$data['name']:$data['tag_name']),
			'notes'=>(string)(isset($data['body'])?$data['body']:''),
			'package'=>'',
			'sha256'=>'',
			'published_at'=>(string)(isset($data['published_at'])?$data['published_at']:''),
			'html_url'=>(string)(isset($data['html_url'])?$data['html_url']:'')
		);
		$sha_url='';
		if(!empty($data['assets'])&&is_array($data['assets'])){
			foreach($data['assets'] as $a){
				$nm=isset($a['name'])?strtolower($a['name']):'';
				$dl=isset($a['browser_download_url'])?$a['browser_download_url']:'';
				if($dl==='')continue;
				if(substr($nm,-4)==='.zip'&&$m['package']==='')$m['package']=$dl;
				if(substr($nm,-7)==='.sha256'&&$sha_url==='')$sha_url=$dl;
				if(!empty($a['digest'])&&stripos($a['digest'],'sha256:')===0&&$m['sha256']==='')$m['sha256']=substr($a['digest'],7);
			}
		}
		if($m['package']===''&&!empty($data['zipball_url']))$m['package']=$data['zipball_url'];
		if($m['sha256']===''&&$sha_url!==''){
			list($sok,$sr)=wj_update_http($sha_url);
			if($sok&&preg_match('/[a-f0-9]{64}/i',$sr,$mm))$m['sha256']=strtolower($mm[0]);
		}
		if(empty($m['version']))return array(false,'release 缺少 tag_name',null);
		return array(true,'',$m);
	}

	// 兼容自定义 manifest
	if(empty($data['version']))return array(false,'更新源缺少 version/tag_name',null);
	$data['package']=isset($data['package'])?$data['package']:(isset($data['url'])?$data['url']:'');
	$data['sha256']=isset($data['sha256'])?strtolower(trim($data['sha256'])):'';
	$data['notes']=isset($data['notes'])?(string)$data['notes']:'';
	$data['name']=isset($data['name'])?(string)$data['name']:$data['version'];
	return array(true,'',$data);
}

function wj_update_rrmdir($dir){
	if(!is_dir($dir))return;
	$items=@scandir($dir);
	if(!$items)return;
	foreach($items as $it){
		if($it==='.'||$it==='..')continue;
		$p=$dir.'/'.$it;
		if(is_dir($p)&&!is_link($p))wj_update_rrmdir($p);else @unlink($p);
	}
	@rmdir($dir);
}

function wj_update_skip($rel){
	$rel=str_replace('\\','/',$rel);
	$rel=ltrim($rel,'/');
	return ($rel===''||$rel==='config.php'||$rel==='install/job.lock'
		||strpos($rel,'images/')===0||strpos($rel,'.update/')===0
		||strpos($rel,'.git/')===0||strpos($rel,'.DS_Store')!==false);
}

function wj_update_copy_tree($src,$dst,$rootLen){
	$count=0;$errors=array();
	$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
	foreach($it as $file){
		$path=$file->getPathname();
		$rel=ltrim(str_replace('\\','/',substr($path,$rootLen)),'/');
		if(wj_update_skip($rel))continue;
		$target=rtrim($dst,'/').'/'.$rel;
		if($file->isDir()){
			if(!is_dir($target)&&!@mkdir($target,0755,true))$errors[]='创建目录失败：'.$rel;
			continue;
		}
		$dir=dirname($target);
		if(!is_dir($dir))@mkdir($dir,0755,true);
		if(!@copy($path,$target))$errors[]='复制失败：'.$rel;else $count++;
	}
	return array($count,$errors);
}

function wj_update_backup(){
	$dir=ROOT.'.update';
	if(!is_dir($dir))@mkdir($dir,0755,true);
	if(!is_dir($dir))return array(false,'无法创建 .update 目录');
	$file=$dir.'/backup-'.date('Ymd-His').'.zip';
	if(!class_exists('ZipArchive'))return array(false,'服务器未安装 ZipArchive');
	$zip=new ZipArchive();
	if($zip->open($file,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)return array(false,'无法创建备份压缩包');
	$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
	foreach($it as $f){
		$path=$f->getPathname();
		$rel=ltrim(str_replace('\\','/',substr($path,strlen(ROOT))),'/');
		if(wj_update_skip($rel))continue;
		if($f->isFile()&&!$f->isLink())$zip->addFile($path,$rel);
	}
	$zip->close();
	if(!is_file($file)||filesize($file)<10)return array(false,'备份文件创建失败');
	return array(true,$file);
}

$my=isset($_POST['my'])?$_POST['my']:(isset($_GET['my'])?$_GET['my']:'');
$default_update_url='https://api.github.com/repos/wimdaw/cron/releases/latest';
$update_url=trim((string)(isset($conf['update_url'])?$conf['update_url']:''));
if($update_url==='')$update_url=$default_update_url;
$manifest=null;$result=null;$result_ok=false;

if($my==='saveurl'){
	$url=trim((string)wj_post('update_url'));
	if($url!==''&&!preg_match('#^https?://#i',$url))showmsg('更新源必须是 http/https 地址。',3);
	else{
		$ok=$DB->query("UPDATE wjob_config SET update_url=? WHERE id='1'",array($url));
		if($ok){$update_url=$url;showmsg('更新源已保存。',1);}
		else showmsg('保存失败：'.htmlspecialchars($DB->error(),ENT_QUOTES),4);
	}
}
elseif($my==='check'){
	$posted_url=trim((string)wj_post('update_url'));
	if($posted_url!==''&&preg_match('#^https?://#i',$posted_url)){
		$update_url=$posted_url;
		$DB->query("UPDATE wjob_config SET update_url=? WHERE id='1'",array($update_url));
	}
	if($update_url==='')showmsg('请先填写更新源 manifest 地址。',3);
	else{
		list($ok,$err,$m)=wj_update_fetch_manifest($update_url);
		if(!$ok)showmsg('检查更新失败：'.htmlspecialchars($err,ENT_QUOTES),4);
		else{$manifest=$m;$_SESSION['wj_update_manifest']=$m;}
	}
}
elseif($my==='apply'){
	$token=isset($_POST['token'])?(string)$_POST['token']:'';
	if(empty($_SESSION['wj_update_token'])||!hash_equals($_SESSION['wj_update_token'],$token)){
		showmsg('更新令牌已失效，请重新检查更新。',4);
	}elseif($update_url===''){
		showmsg('请先配置更新源。',4);
	}else{
		list($ok,$err,$m)=wj_update_fetch_manifest($update_url);
		if(!$ok){
			showmsg('读取更新信息失败：'.htmlspecialchars($err,ENT_QUOTES),4);
		}elseif(empty($m['package'])){
			showmsg('manifest 缺少 package 下载地址。',4);
		}elseif(!class_exists('ZipArchive')){
			showmsg('服务器未安装 ZipArchive，无法在线解压更新包。',4);
		}elseif(!is_writable(ROOT)){
			showmsg('网站根目录不可写，无法更新。请给 PHP 进程写权限或手动更新。',4);
		}else{
			$updir=ROOT.'.update';
			if(!is_dir($updir))@mkdir($updir,0755,true);
			@file_put_contents($updir.'/.htaccess',"Deny from all\n");
			@file_put_contents($updir.'/index.html','');
			$zipfile=$updir.'/package-'.date('Ymd-His').'.zip';
			$staging=$updir.'/staging-'.date('Ymd-His');
			list($dl_ok,$dl_msg)=wj_update_http($m['package'],$zipfile);
			if(!$dl_ok){
				@unlink($zipfile);
				showmsg('下载更新包失败：'.htmlspecialchars($dl_msg,ENT_QUOTES),4);
			}elseif($m['sha256']!==''&&!hash_equals($m['sha256'],hash_file('sha256',$zipfile))){
				@unlink($zipfile);
				showmsg('更新包 SHA256 校验失败，已中止更新。',4);
			}else{
				$zip=new ZipArchive();
				if($zip->open($zipfile)!==true){
					@unlink($zipfile);
					showmsg('更新包不是有效的 ZIP 文件。',4);
				}else{
					$zip_ok=true;
					$zip_error='';
					for($i=0;$i<$zip->numFiles;$i++){
						$name=str_replace('\\','/',(string)$zip->getNameIndex($i));
						if(strpos($name,'../')!==false||substr($name,0,1)==='/'||preg_match('#^[a-zA-Z]:#',$name)){
							$zip_ok=false;$zip_error='压缩包包含非法路径：'.$name;break;
						}
					}
					if(!$zip_ok){$zip->close();showmsg(htmlspecialchars($zip_error,ENT_QUOTES),4);}
					elseif(!$zip->extractTo($staging)){$zip->close();showmsg('解压更新包失败，请检查目录权限。',4);}
					else{
						$zip->close();
						$src=$staging;
						$items=@scandir($staging);
						$real=array_values(array_diff($items,array('.','..')));
						if(count($real)===1&&is_dir($staging.'/'.$real[0]))$src=$staging.'/'.$real[0];
						if(!is_file($src.'/index.php')||!is_file($src.'/includes/common.php')){
							showmsg('更新包结构不正确：缺少 index.php 或 includes/common.php。',4);
						}else{
							list($bok,$bpath)=wj_update_backup();
							if(!$bok){
								showmsg('创建备份失败，已中止更新：'.htmlspecialchars($bpath,ENT_QUOTES),4);
							}else{
								$old_switch=isset($conf['switch'])?$conf['switch']:'1';
								$DB->query("UPDATE wjob_config SET switch='0' WHERE id='1'");
								list($copied,$errors)=wj_update_copy_tree($src,ROOT,strlen($src));
								$DB->query("UPDATE wjob_config SET switch=? WHERE id='1'",array($old_switch));
								if(function_exists('opcache_reset'))@opcache_reset();
								wj_update_rrmdir($staging);
								$backup_rel=str_replace(ROOT,'',$bpath);
								if(count($errors)){
									$result_ok=false;
									$result='更新已执行，但有 '.count($errors).' 个文件复制失败，请用备份回滚。';
								}else{
									$result_ok=true;
									$result='已更新 '.$copied.' 个文件，新版本将在刷新后生效。';
								}
								$result.='<br/>当前版本：'.htmlspecialchars(VERSION,ENT_QUOTES).'，目标版本：'.htmlspecialchars($m['version'],ENT_QUOTES)
									.'<br/>备份文件：<code>'.htmlspecialchars($backup_rel,ENT_QUOTES).'</code>';
								if(count($errors))$result.='<br/><span class="text-bad">'.htmlspecialchars(implode('；',$errors),ENT_QUOTES).'</span>';
								$_SESSION['wj_update_token']=null;
							}
						}
					}
				}
			}
		}
	}
}

if(empty($_SESSION['wj_update_token']))$_SESSION['wj_update_token']=bin2hex(function_exists('random_bytes')?random_bytes(16):uniqid('',true));
$token=$_SESSION['wj_update_token'];
$has_update=$manifest?(wj_update_version_num($manifest['version'])>wj_update_version_num(defined('VERSION_NAME')?VERSION_NAME:VERSION)):false;
?>
<div class="page-head">
  <div class="page-head-copy">
    <div class="page-eyebrow"><a href="index.php?mod=admin" style="color:var(--ink-3);">后台管理</a> / 系统设置</div>
    <h1>版本更新</h1>
    <p class="page-sub">默认读取 GitHub 最新 Release，校验安装包并自动备份后覆盖更新。</p>
  </div>
</div>
<div class="stat-grid cols-3">
  <div class="stat-card">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('code');?></span><span class="stat-label">当前程序版本</span></div>
    <div class="stat-value" style="font-size:23px;"><?php echo htmlspecialchars(defined('VERSION_NAME')?VERSION_NAME:VERSION,ENT_QUOTES);?></div>
    <div class="stat-extra">数据库版本 <?php echo htmlspecialchars(isset($conf['version'])?$conf['version']:'-',ENT_QUOTES);?></div>
  </div>
  <div class="stat-card stat-info">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('refresh');?></span><span class="stat-label">更新环境</span></div>
    <div class="stat-value" style="font-size:20px;"><?php echo class_exists('ZipArchive')?'就绪':'缺少 ZipArchive';?></div>
    <div class="stat-extra">PHP <?php echo PHP_VERSION;?> · 根目录<?php echo is_writable(ROOT)?'可写':'不可写';?></div>
  </div>
  <div class="stat-card stat-ok">
    <div class="stat-top"><span class="stat-icon"><?php echo app_icon('shield');?></span><span class="stat-label">更新源</span></div>
    <div class="stat-value" style="font-size:17px;line-height:1.35;word-break:break-all;"><?php echo $update_url!==''?htmlspecialchars($update_url,ENT_QUOTES):'未配置';?></div>
    <div class="stat-extra">支持 HTTPS manifest</div>
  </div>
</div>

<?php if($result!==null){?>
<div class="message-card <?php echo $result_ok?'msg-success':'msg-warning';?>" style="margin:0 0 20px;max-width:none;text-align:left;">
  <div class="message-icon"><?php echo app_icon($result_ok?'check':'alert');?></div>
  <div class="message-copy"><h2><?php echo $result_ok?'更新完成':'更新提示';?></h2><div class="message-body"><?php echo $result;?></div></div>
</div>
<?php }?>

<section class="form-card" style="margin-bottom:18px;">
  <div class="section-head" style="margin-bottom:14px;"><h2><?php echo app_icon('link');?> 更新源</h2><p>填写返回 JSON manifest 的地址，保存后可检查更新</p></div>
  <form action="index.php?mod=admin-update" method="post">
    <div class="form-group"><label for="update-url">Release 检测地址</label><input type="url" class="form-control" id="update-url" name="update_url" value="<?php echo htmlspecialchars($update_url,ENT_QUOTES);?>" placeholder="https://api.github.com/repos/wimdaw/cron/releases/latest"></div>
    <div class="form-actions" style="border-top:0;padding-top:4px;margin-top:0;"><button class="btn btn-primary" type="submit" name="my" value="saveurl"><?php echo app_icon('check');?> 保存更新源</button><button class="btn btn-default" type="submit" name="my" value="check"><?php echo app_icon('refresh');?> 检查更新</button></div>
  </form>
  <div class="alert alert-info" style="margin-top:16px;margin-bottom:0;">默认使用仓库最新 Release API：<code>https://api.github.com/repos/wimdaw/cron/releases/latest</code>，会自动读取 tag 版本与 zip 资产；也可填写自定义 JSON manifest。</div>
</section>

<?php if($manifest){?>
<section class="form-card" style="margin-bottom:18px;">
  <div class="section-head" style="margin-bottom:14px;">
    <h2><?php echo app_icon($has_update?'sparkles':'check');?> <?php echo $has_update?'发现新版本':'已是最新版本';?></h2>
    <p>目标版本 <?php echo htmlspecialchars($manifest['version'],ENT_QUOTES);?> · <?php echo htmlspecialchars($manifest['name'],ENT_QUOTES);?></p>
  </div>
  <?php if($manifest['notes']!==''){?><div class="alert alert-info"><?php echo nl2br(htmlspecialchars($manifest['notes'],ENT_QUOTES));?></div><?php }?>
  <div class="kv-list">
    <div class="kv-row"><span class="kv-key">下载地址</span><span class="kv-val"><code><?php echo htmlspecialchars($manifest['package'],ENT_QUOTES);?></code></span></div>
    <div class="kv-row"><span class="kv-key">SHA256</span><span class="kv-val"><?php echo $manifest['sha256']!==''?htmlspecialchars($manifest['sha256'],ENT_QUOTES):'<span class="text-warn">未提供（不建议）</span>';?></span></div>
  </div>
  <?php if($has_update&&$manifest['package']!==''){?>
  <form action="index.php?mod=admin-update" method="post" onsubmit="return confirm('将自动备份并覆盖程序文件，确定现在更新吗？');" style="margin-top:18px;">
    <input type="hidden" name="my" value="apply"><input type="hidden" name="token" value="<?php echo htmlspecialchars($token,ENT_QUOTES);?>">
    <button type="submit" class="btn btn-primary"><?php echo app_icon('download');?> 立即更新到 <?php echo htmlspecialchars($manifest['version'],ENT_QUOTES);?></button>
  </form>
  <?php }?>
</section>
<?php }?>

<section class="panel panel-compact">
  <div class="panel-heading"><h3 class="panel-title"><?php echo app_icon('info');?> 更新说明</h3></div>
  <div class="panel-body">
    <ol class="notice-list">
      <li>更新前会自动把现有程序文件打包到 <code>.update/</code> 目录。</li>
      <li><code>config.php</code>、<code>images/</code> 与定时锁文件不会被覆盖。</li>
      <li>更新期间站点会短暂进入维护状态，完成后自动恢复。</li>
      <li>数据库结构会在新版本首次访问时自动升级；建议更新前备份数据库。</li>
      <li>如果更新失败，可下载备份 ZIP 手动回滚。</li>
    </ol>
  </div>
</section>
<?php
include(ROOT.'includes/foot.php');
echo '</div></div></body></html>';
?>