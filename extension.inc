<?php
/***************************************************************************  
 *                               extension.inc
 *                            -------------------                         
 *   begin                : Saturday, Feb 13, 2001 
 *   copyright            : (C) 2001 The phpBB Group        
 *   email                : support@phpbb.com                           
 *   modified             : Thursday, Feb 27, 2025 by Helter
 *                                                          
 *   $Id$
 *                                                            
 * 
 ***************************************************************************/ 

if ( !defined('IN_PHPBB') )
{
	die("Hacking attempt");
}

//
// Change this if your extension is not .php!
//
$phpEx = "php";

include(dirname(__FILE__) . '/includes/php_compat.' . $phpEx);

$starttime = 0;

?>