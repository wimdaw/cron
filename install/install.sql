DROP TABLE IF EXISTS `wjob_user`;
create table `wjob_user` (
`userid` int(11) NOT NULL auto_increment,
`pass` varchar(255) NOT NULL,
`user` varchar(150) NOT NULL,
`num` varchar(100) NOT NULL default '0',
`date` datetime NOT NULL,
`last` datetime NOT NULL,
`zcip` VARCHAR(45) DEFAULT NULL,
`dlip` VARCHAR(45) DEFAULT NULL,
`email` varchar(150) NULL,
`groupid` int(11) NOT NULL DEFAULT '1',
`email_verified` tinyint(1) NOT NULL DEFAULT '0',
`email_token` varchar(64) NULL,
`email_expire` int(11) NOT NULL DEFAULT '0',
`email_send` int(11) NOT NULL DEFAULT '0',
`reset_token` varchar(64) NULL,
`reset_expire` int(11) NOT NULL default '0',
`reset_send` int(11) NOT NULL default '0',
  PRIMARY KEY  (`userid`),
  UNIQUE KEY `user` (`user`),
  KEY `reset_token` (`reset_token`),
  KEY `date_zcip` (`date`,`zcip`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `wjob_group`;
CREATE TABLE `wjob_group` (
`groupid` int(11) NOT NULL AUTO_INCREMENT,
`name` varchar(50) NOT NULL,
`min_interval` int(11) NOT NULL DEFAULT '300',
`description` varchar(255) NULL,
PRIMARY KEY (`groupid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;

INSERT INTO `wjob_group` (`name`,`min_interval`,`description`) VALUES
('普通会员', 300, '默认用户组，最快 5 分钟一次'),
('高级会员', 30, '可创建最快 30 秒一次的任务');

DROP TABLE IF EXISTS `wjob_info`;
create table `wjob_info` (
`sysid` int(11) NOT NULL,
`last` datetime NULL,
`times` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`sysid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `wjob_info`(`sysid`, `times`) VALUES
('0', '0'),('1', '0'),('2', '0'),('3', '0'),
('4', '0'),('5', '0'),('6', '0'),('7', '0'),('8', '0');

DROP TABLE IF EXISTS `wjob_job`;
create table `wjob_job` (
`jobid` int(11) NOT NULL auto_increment,
`sysid` INT(11) NOT NULL,
`type` INT(4) NOT NULL default '0',
`url` text NOT NULL,
`lx` varchar(150) NOT NULL default '0',
`mc` VARCHAR(255) NOT NULL default '网址监控任务',
`usep` int(1) NULL,
`proxy` varchar(30) NULL,
`referer` varchar(250) NULL,
`useragent` varchar(250) NULL,
`start` int(2) NULL,
`stop` int(2) NULL,
`zt` int(1) NOT NULL default '0',
`post` int(1) NULL,
`postfields` text NULL,
`cookie` text NULL,
`timea` datetime NOT NULL,
`timeb` datetime NOT NULL,
`times` varchar(250) NOT NULL default '0',
`pl` INT(11) NOT NULL DEFAULT '0',
`time` INT(11) NOT NULL DEFAULT '0',
`st` TINYINT(1) NOT NULL DEFAULT '0',
`fail` INT(11) NOT NULL DEFAULT '0',
`lastcode` INT(11) NOT NULL DEFAULT '0',
`rt` INT(11) NOT NULL DEFAULT '0',
`alerted` TINYINT(1) NOT NULL DEFAULT '0',
`alerttime` INT(11) NOT NULL DEFAULT '0',
 PRIMARY KEY (`jobid`),
 KEY `lx` (`lx`),
 KEY `sysid_zt` (`sysid`,`zt`),
 KEY `url` (`url`(191))
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

DROP TABLE IF EXISTS `wjob_config`;
create table `wjob_config` (
`id` int(1) NOT NULL auto_increment,
`zc` int(1) NOT NULL default '1',
`max` int(10) NOT NULL default '120',
`sjyl` int(1) NOT NULL default '0',
`pagesize` int(10) NOT NULL default '30',
`sitename` text NULL,
`sitetitle` text NULL,
`build` datetime NULL,
`gg` text NULL,
`times` int(11) NOT NULL default '0',
`interval` int(10) NOT NULL DEFAULT '50',
`version` int(4) NOT NULL DEFAULT '6000',
`switch` int(1) NOT NULL DEFAULT '1',
`css` int(1) NOT NULL DEFAULT '1',
`css2` int(1) NOT NULL DEFAULT '2',
`sysnum` int(2) NOT NULL DEFAULT '4',
`sysnames` TEXT NULL,
`sysmax` TEXT NULL,
`sysfreq` TEXT NULL,
`update_url` VARCHAR(500) NULL,
`bulk` INT( 10 ) NOT NULL DEFAULT '10',
`adminid` INT( 10 ) NOT NULL DEFAULT '1',
`seconds` VARCHAR( 150 ) NOT NULL DEFAULT '0-0-0-0-0-0-0-0',
`show` TEXT NULL,
`block` TEXT NULL,
`banned` TEXT NULL,
`multi` VARCHAR( 150 ) NOT NULL DEFAULT '0-0-0-0-0-0-0-0',
`loop` VARCHAR(150) NOT NULL DEFAULT '0-0-0-0-0-0-0-0',
`cronkey` VARCHAR(150) DEFAULT NULL,
`siteurl` VARCHAR(150) NULL,
`mail_name` VARCHAR(150) NULL,
`mail_pwd` VARCHAR(500) NULL,
`mail_stmp` VARCHAR(150) NULL,
`mail_port` VARCHAR(150) NULL,
`alert_enable` TINYINT(1) NOT NULL DEFAULT '0',
`alert_fail` INT(10) NOT NULL DEFAULT '3',
`alert_interval` INT(10) NOT NULL DEFAULT '3600',
`mail_rate_global` INT(10) NOT NULL DEFAULT '60',
`mail_rate_ip` INT(10) NOT NULL DEFAULT '5',
`mail_rate_window` INT(10) NOT NULL DEFAULT '3600',
PRIMARY KEY  (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

/* 发信日志：用于统计与限流（防止触发邮箱服务商风控） */
DROP TABLE IF EXISTS `wjob_mail_log`;
create table `wjob_mail_log` (
`id` int(11) NOT NULL auto_increment,
`type` VARCHAR(20) NOT NULL DEFAULT '',
`mail` VARCHAR(150) NOT NULL DEFAULT '',
`ip` VARCHAR(45) NOT NULL DEFAULT '',
`ctime` INT(11) NOT NULL DEFAULT '0',
`ok` TINYINT(1) NOT NULL DEFAULT '0',
PRIMARY KEY (`id`),
KEY `ctime` (`ctime`),
KEY `ip_ctime` (`ip`,`ctime`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `wjob_config` (`id`, `zc`, `max`, `sjyl`, `pagesize`, `sitename`, `gg`, `times`, `interval`, `version`, `switch`, `css`, `css2`, `sysnum`, `sysnames`, `sysmax`, `sysfreq`, `bulk`, `adminid`, `seconds`, `show`) VALUES
(1, 1, 120, 0, 30, '云监控', '<font color=green>★云监控：网址可用性定时检测，异常自动邮件通知★</font>', 0, 50, 6000, 1, 1, 2, 4, '||||', '120|120|120|120', '300|300|300|300', 10, 1, '0-0-0-0-0-0-0-0', '1分钟|1分钟|1分钟|5分钟|5分钟|6小时|6小时|12小时')
