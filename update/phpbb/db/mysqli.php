<?php
/***************************************************************************
 *                                 mysqli.php
 *                            -------------------
 *   begin                : Saturday, Feb 13, 2026
 *   copyright            : (C) 2001 The phpBB Group
 *   email                : supportphpbb.com
 *   modified             : Tuesday, Feb 27, 2024 by Helter @ integramod.com
 *
 *   MySQLi driver for PHP 5.6 through 8.5.
 *
 ***************************************************************************/

/***************************************************************************
 *
 *   This program is free software; you can redistribute it and/or modify
 *   it under the terms of the GNU General Public License as published by
 *   the Free Software Foundation; either version 2 of the License, or
 *   (at your option) any later version.
 *
 ***************************************************************************/

if(!defined("SQL_LAYER"))
{

define("SQL_LAYER","mysqli");

class sql_db
{

	var $db_connect_id;
	var $query_result;
	var $row = array();
	var $rowset = array();
	var $num_queries = 0;
	var $in_transaction = 0;

	//
	// Constructor
	//
	function __construct($sqlserver, $sqluser, $sqlpassword, $database, $persistency = true)
	{
		$this->sql_db($sqlserver, $sqluser, $sqlpassword, $database, $persistency);
	}

	function sql_db($sqlserver, $sqluser, $sqlpassword, $database, $persistency = true)
	{
		$this->persistency = $persistency;
		$this->user = $sqluser;
		$this->password = $sqlpassword;
		$this->server = $sqlserver;
		$this->dbname = $database;

		if (function_exists('mysqli_report'))
		{
			mysqli_report(MYSQLI_REPORT_OFF);
		}

		$host = $this->server;
		$port = 0;
		$socket = '';

		if (preg_match('/^(.*):(\d+)$/', $host, $matches))
		{
			$host = $matches[1];
			$port = (int) $matches[2];
		}
		else if (preg_match('#^(.*):(/.+)$#', $host, $matches))
		{
			$host = $matches[1];
			$socket = $matches[2];
		}

		if ($this->persistency && strpos($host, 'p:') !== 0)
		{
			$host = 'p:' . $host;
		}

		$this->db_connect_id = mysqli_connect($host, $this->user, $this->password, '', $port, $socket);

		if( $this->db_connect_id )
		{
			if( $database != "" )
			{
				$this->dbname = $database;
				$dbselect = mysqli_select_db($this->db_connect_id, $this->dbname);

				if( !$dbselect )
				{
					mysqli_close($this->db_connect_id);
					$this->db_connect_id = $dbselect;
				}
				else
				{
					$this->sql_set_charset();
				}
			}

			return $this->db_connect_id;
		}
		else
		{
			return false;
		}
	}

	//
	// Keep the client charset aligned with the database so PHP 8.1's
	// utf8mb4 default does not rewrite legacy latin1 phpBB data.
	//
	function sql_set_charset()
	{
		$charset_result = mysqli_query($this->db_connect_id, "SELECT @@character_set_database AS charset");

		if (!$charset_result)
		{
			return false;
		}

		$charset_row = mysqli_fetch_assoc($charset_result);
		mysqli_free_result($charset_result);

		if (empty($charset_row['charset']))
		{
			return false;
		}

		$charset = $charset_row['charset'];
		if ($charset == 'utf8mb3')
		{
			$charset = 'utf8';
		}

		return @mysqli_set_charset($this->db_connect_id, $charset);
	}

	function sql_result_key($query_id)
	{
		if (is_object($query_id))
		{
			return spl_object_hash($query_id);
		}

		return (string) $query_id;
	}

	function sql_fetch_assoc($query_id)
	{
		if (!is_object($query_id))
		{
			return false;
		}

		$row = mysqli_fetch_assoc($query_id);

		if ($row === null)
		{
			return false;
		}

		return $row;
	}

	function sql_map_type($type)
	{
		switch ($type)
		{
			case MYSQLI_TYPE_TINY:
			case MYSQLI_TYPE_SHORT:
			case MYSQLI_TYPE_LONG:
			case MYSQLI_TYPE_LONGLONG:
			case MYSQLI_TYPE_INT24:
				return 'int';
			case MYSQLI_TYPE_DECIMAL:
			case MYSQLI_TYPE_NEWDECIMAL:
			case MYSQLI_TYPE_FLOAT:
			case MYSQLI_TYPE_DOUBLE:
				return 'real';
			case MYSQLI_TYPE_TIMESTAMP:
				return 'timestamp';
			case MYSQLI_TYPE_DATE:
			case MYSQLI_TYPE_NEWDATE:
				return 'date';
			case MYSQLI_TYPE_TIME:
				return 'time';
			case MYSQLI_TYPE_DATETIME:
				return 'datetime';
			case MYSQLI_TYPE_YEAR:
				return 'year';
			case MYSQLI_TYPE_BLOB:
			case MYSQLI_TYPE_TINY_BLOB:
			case MYSQLI_TYPE_MEDIUM_BLOB:
			case MYSQLI_TYPE_LONG_BLOB:
				return 'blob';
			case MYSQLI_TYPE_NULL:
				return 'null';
			default:
				return 'string';
		}
	}

	//
	// Other base methods
	//
	function sql_close()
	{
		if( $this->db_connect_id )
		{
			//
			// Commit any remaining transactions
			//
			if( $this->in_transaction )
			{
				mysqli_query($this->db_connect_id, "COMMIT");
			}

			return mysqli_close($this->db_connect_id);
		}
		else
		{
			return false;
		}
	}

	//
	// Base query method
	//
	function sql_query($query = "", $transaction = FALSE)
	{
		//
		// Remove any pre-existing queries
		//
		unset($this->query_result);

		if( $query != "" )
		{
			$this->num_queries++;
			if( $transaction == BEGIN_TRANSACTION && !$this->in_transaction )
			{
				$result = mysqli_query($this->db_connect_id, "BEGIN");
				if(!$result)
				{
					return false;
				}
				$this->in_transaction = TRUE;
			}

			$this->query_result = mysqli_query($this->db_connect_id, $query);
		}
		else
		{
			if( $transaction == END_TRANSACTION && $this->in_transaction )
			{
				$result = mysqli_query($this->db_connect_id, "COMMIT");
			}
		}

		if( $this->query_result )
		{
			$result_key = $this->sql_result_key($this->query_result);
			unset($this->row[$result_key]);
			unset($this->rowset[$result_key]);

			if( $transaction == END_TRANSACTION && $this->in_transaction )
			{
				$this->in_transaction = FALSE;

				if ( !mysqli_query($this->db_connect_id, "COMMIT") )
				{
					mysqli_query($this->db_connect_id, "ROLLBACK");
					return false;
				}
			}

			return $this->query_result;
		}
		else
		{
			if( $this->in_transaction )
			{
				mysqli_query($this->db_connect_id, "ROLLBACK");
				$this->in_transaction = FALSE;
			}
			return false;
		}
	}

	//
	// Other query methods
	//
	function sql_numrows($query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		return ( is_object($query_id) ) ? mysqli_num_rows($query_id) : false;
	}

	function sql_affectedrows()
	{
		return ( $this->db_connect_id ) ? mysqli_affected_rows($this->db_connect_id) : false;
	}

	function sql_numfields($query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		return ( is_object($query_id) ) ? mysqli_num_fields($query_id) : false;
	}

	function sql_fieldname($offset, $query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if ( !is_object($query_id) )
		{
			return false;
		}

		$field = mysqli_fetch_field_direct($query_id, $offset);

		return ( $field ) ? $field->name : false;
	}

	function sql_fieldtype($offset, $query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if ( !is_object($query_id) )
		{
			return false;
		}

		$field = mysqli_fetch_field_direct($query_id, $offset);

		return ( $field ) ? $this->sql_map_type($field->type) : false;
	}

	function sql_fetchrow($query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if( $query_id )
		{
			$result_key = $this->sql_result_key($query_id);
			$this->row[$result_key] = $this->sql_fetch_assoc($query_id);
			return $this->row[$result_key];
		}
		else
		{
			return false;
		}
	}

	function sql_fetchrowset($query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if( $query_id )
		{
			$result = array();
			$result_key = $this->sql_result_key($query_id);
			unset($this->rowset[$result_key]);
			unset($this->row[$result_key]);

			while($this->rowset[$result_key] = $this->sql_fetch_assoc($query_id))
			{
				$result[] = $this->rowset[$result_key];
			}

			return $result;
		}
		else
		{
			return false;
		}
	}

	function sql_fetchfield($field, $rownum = -1, $query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if( $query_id )
		{
			if( $rownum > -1 )
			{
				if ( !is_object($query_id) || !mysqli_data_seek($query_id, $rownum) )
				{
					return false;
				}

				$row = $this->sql_fetch_assoc($query_id);
				$result = ( is_array($row) && isset($row[$field]) ) ? $row[$field] : false;
			}
			else
			{
				$result_key = $this->sql_result_key($query_id);

				if( empty($this->row[$result_key]) && empty($this->rowset[$result_key]) )
				{
					if( $this->sql_fetchrow($query_id) )
					{
						$result = $this->row[$result_key][$field];
					}
				}
				else
				{
					if( $this->rowset[$result_key] )
					{
						$result = $this->rowset[$result_key][0][$field];
					}
					else if( $this->row[$result_key] )
					{
						$result = $this->row[$result_key][$field];
					}
				}
			}

			return $result;
		}
		else
		{
			return false;
		}
	}

	function sql_rowseek($rownum, $query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		return ( is_object($query_id) ) ? mysqli_data_seek($query_id, $rownum) : false;
	}

	function sql_nextid()
	{
		return ( $this->db_connect_id ) ? mysqli_insert_id($this->db_connect_id) : false;
	}

	function sql_freeresult($query_id = 0)
	{
		if( !$query_id )
		{
			$query_id = $this->query_result;
		}

		if ( $query_id )
		{
			$result_key = $this->sql_result_key($query_id);
			unset($this->row[$result_key]);
			unset($this->rowset[$result_key]);

			if ( is_object($query_id) )
			{
				mysqli_free_result($query_id);
			}

			return true;
		}
		else
		{
			return false;
		}
	}

	function sql_error()
	{
		if ( $this->db_connect_id )
		{
			$result['message'] = mysqli_error($this->db_connect_id);
			$result['code'] = mysqli_errno($this->db_connect_id);
		}
		else
		{
			$message = mysqli_connect_error();
			$result['message'] = ($message === null) ? '' : $message;
			$result['code'] = mysqli_connect_errno();
		}

		return $result;
	}

} // class sql_db

} // if ... define

?>
