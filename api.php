<?php
//API功能
$mod='blank';
include("./includes/common.php");

$api_my=wj_get('my');

if($api_my=='siteinfo') {
	$zongs=$DB->count("SELECT count(*) from wjob_job WHERE 1");
	$users=$DB->count("SELECT count(*) from wjob_user WHERE 1");
	if(function_exists("sys_getloadavg"))
		$fz=sys_getloadavg();
	else
		$fz=null;
	$siteinfo=array('name'=>$conf['sitename'],'version'=>VERSION,'users'=>$users,'zongs'=>$zongs,'times'=>$info['times'],'last'=>$info['last'],'fz'=>$fz);
	wj_json_output($siteinfo);
	exit;
}elseif($api_my=='gg'){	
	header("content-Type: text/html; charset=utf-8");
	echo $conf['gg'];
}elseif($api_my=='client') {
	header("Content-Type: application/json; charset=utf-8");
	if($islogin==1){
		$act=daddslashes(wj_get('act'));
		$result=array('code'=>0);
		if($act=='syslist'){
			//一次性分组统计，避免逐个系统 count(*)
			$all_count=array();
			$my_count=array();
			$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job GROUP BY sysid");
			while($r=$DB->fetch($rs))$all_count[$r['sysid']]=$r['c'];
			$rs=$DB->query("SELECT sysid,count(*) as c FROM wjob_job WHERE lx=? GROUP BY sysid",array($gl));
			while($r=$DB->fetch($rs))$my_count[$r['sysid']]=$r['c'];

			$result['count']=$conf['sysnum'];
			$show=explode('|',$conf['show']);
			$result['data']=array();
			for($i=1;$i<=$conf['sysnum'];$i++){
				$result['data'][]=array(
					'id'=>$i,
					'name'=>isset($sysname[$i])?$sysname[$i]:$i,
					'all'=>isset($all_count[$i])?$all_count[$i]:0,
					'my'=>isset($my_count[$i])?$my_count[$i]:0,
					'max'=>isset($sysmax[$i])?intval($sysmax[$i]):intval($conf['max']),
					'freq'=>isset($sysfreq[$i])?intval($sysfreq[$i]):300,
					'pl'=>isset($show[($i-1)])?$show[($i-1)]:''
				);
			}
			wj_json_output($result);
		}elseif($act=='user'){
			$result=array('userid'=>$row['userid'],'user'=>$row['user'],'jobnum'=>$row['num'],'regdate'=>$row['date'],'lastdate'=>$row['last'],'regip'=>$row['zcip'],'lastip'=>$row['dlip'],'email'=>isset($row['email'])?$row['email']:'');
			wj_json_output($result);
		}elseif($act=='rw'){
			$jobid=intval(wj_get('jobid'));
			$row=$DB->get_row("SELECT *FROM wjob_job where jobid=? and lx=? limit 1",array($jobid,$gl));
			if(!is_array($row))$row=array();
			wj_json_output($row);
		}elseif($act=='list'){
			$where='';
			if(wj_get('sys')!=='') {
				$sysid=intval(wj_get('sys'));
				$where="sysid='".$sysid."'";
			}
			if($where=='')$where='1';
			$gls=$DB->count("SELECT count(*) from wjob_job WHERE lx=? and $where",array($gl));
			$pagesize=intval($conf['pagesize']);
			if($pagesize<1)$pagesize=30;
			if (wj_get('page')==='') {
				$page = 1;
				$pageu = 0;
			} else {
				$page = intval(wj_get('page'));
				if($page<1)$page=1;
				$pageu = ($page - 1) * $pagesize;
			}
			$s = ceil($gls / $pagesize);
			$result=array('code'=>0,'count'=>$gls,'page'=>$page,'pagesize'=>$pagesize,'pages'=>$s,'data'=>array());
			$rs=$DB->query("SELECT * FROM wjob_job WHERE lx=? and $where order by jobid desc limit $pageu,$pagesize",array($gl));
			while($myrow = $DB->fetch($rs))
			{
				$result['data'][]=$myrow;
			}
			wj_json_output($result);
		}else{
			$result['code']=-1;
			$result['error']='无效请求';
			wj_json_output($result);
		}
	}else{
		$result['code']=-4;
		$result['error']='登录失败，可能是密码错误或者身份失效了';
		wj_json_output($result);
	}
	exit;
}
?>
