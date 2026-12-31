<?php
/***************************************************************************
 *                              php_compat.php
 *                            -------------------
 *   begin                : Tuesday, Feb 27, 2024
 *   copyright            : (C) 2024 Helter @ integramod.com
 *   
 *                        Compatibility shims for non-updated mods on PHP 5.6 through 8.5.
 *                        Not required by the updated phpBB core. Loaded once, before any removed function is called.
 *
 *
 ***************************************************************************/

if (defined('PHPBB_PHP_COMPAT'))
{
	return;
}
define('PHPBB_PHP_COMPAT', true);

if (!function_exists('each'))
{
	function each(&$array)
	{
		if (!is_array($array))
		{
			return false;
		}

		$key = key($array);
		if ($key === null)
		{
			return false;
		}

		$value = current($array);
		next($array);

		return array(
			1 => $value,
			'value' => $value,
			0 => $key,
			'key' => $key
		);
	}
}

if (!function_exists('phpbb_posix_to_pcre'))
{
	function phpbb_posix_to_pcre($pattern, $ignore_case)
	{
		$delimiter = "\x01";
		$modifiers = 's' . ($ignore_case ? 'i' : '');

		return $delimiter . str_replace($delimiter, '\\' . $delimiter, $pattern) . $delimiter . $modifiers;
	}
}

if (!function_exists('ereg'))
{
	function ereg($pattern, $string, &$regs = null)
	{
		$matches = array();
		$result = @preg_match(phpbb_posix_to_pcre($pattern, false), (string) $string, $matches);

		if ($result === 1)
		{
			if (func_num_args() >= 3)
			{
				$regs = $matches;
			}

			return strlen($matches[0]);
		}

		return false;
	}
}

if (!function_exists('eregi'))
{
	function eregi($pattern, $string, &$regs = null)
	{
		$matches = array();
		$result = @preg_match(phpbb_posix_to_pcre($pattern, true), (string) $string, $matches);

		if ($result === 1)
		{
			if (func_num_args() >= 3)
			{
				$regs = $matches;
			}

			return strlen($matches[0]);
		}

		return false;
	}
}

if (!function_exists('ereg_replace'))
{
	function ereg_replace($pattern, $replacement, $string)
	{
		$result = @preg_replace(phpbb_posix_to_pcre($pattern, false), $replacement, (string) $string);

		return ($result === null) ? false : $result;
	}
}

if (!function_exists('eregi_replace'))
{
	function eregi_replace($pattern, $replacement, $string)
	{
		$result = @preg_replace(phpbb_posix_to_pcre($pattern, true), $replacement, (string) $string);

		return ($result === null) ? false : $result;
	}
}

if (!function_exists('split'))
{
	function split($pattern, $string, $limit = -1)
	{
		$result = @preg_split(phpbb_posix_to_pcre($pattern, false), (string) $string, $limit);

		return ($result === false) ? false : $result;
	}
}

if (!function_exists('spliti'))
{
	function spliti($pattern, $string, $limit = -1)
	{
		$result = @preg_split(phpbb_posix_to_pcre($pattern, true), (string) $string, $limit);

		return ($result === false) ? false : $result;
	}
}

if (!function_exists('get_magic_quotes_gpc'))
{
	function get_magic_quotes_gpc()
	{
		return false;
	}
}

if (!function_exists('get_magic_quotes_runtime'))
{
	function get_magic_quotes_runtime()
	{
		return false;
	}
}

if (!function_exists('set_magic_quotes_runtime'))
{
	function set_magic_quotes_runtime($new_setting)
	{
		return false;
	}
}

if (!function_exists('phpbb_unserialize'))
{
	function phpbb_unserialize($value)
	{
		$data = @unserialize($value);

		if (!is_array($data))
		{
			return array();
		}

		return $data;
	}
}

if (!function_exists('phpbb_php_compat_error_handler'))
{
	function phpbb_php_compat_error_handler($errno, $errstr)
	{
		if (!(error_reporting() & $errno))
		{
			return false;
		}

		if ($errno === E_WARNING)
		{
			$suppressed = array(
				'Undefined array key',
				'Undefined variable',
				'Undefined property',
				'Trying to access array offset on null',
				'Trying to access array offset on false',
				'Trying to access array offset on value of type null',
				'Trying to access array offset on value of type bool',
				'Attempt to read property',
				'Trying to get property',
				'Array to string conversion',
				'Cannot use bool as array'
			);

			foreach ($suppressed as $needle)
			{
				if (strpos($errstr, $needle) !== false)
				{
					return true;
				}
			}
		}

		return false;
	}
}

set_error_handler('phpbb_php_compat_error_handler');

?>
