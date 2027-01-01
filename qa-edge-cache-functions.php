<?php

/*
	Shared helper (a normal file: Q2A override files may only define overriding functions).
*/

function qa_edge_cache_candidate()
{
	if (qa_opt('q2a_edge_cache_off')) {
		return false;
	}
	return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
		&& !isset($_SESSION)
		&& empty($_COOKIE[session_name()])
		&& empty($_COOKIE['qa_session'])
		&& empty($_COOKIE['qa_key']);
}
