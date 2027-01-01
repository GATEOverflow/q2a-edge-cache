<?php

/*
	A logged-out visitor's GET request that carries none of Q2A's cookies is served without
	starting a PHP session or setting the form key cookie, so its page can be shared by a CDN.
	Anything with a session, login or key cookie, and every POST, goes through Q2A unchanged.
*/

function qa_get_logged_in_userid()
{
	if (qa_edge_cache_candidate()) {
		return null; // no session or login cookie: nobody is logged in, and no session is started
	}
	return qa_get_logged_in_userid_base();
}

function qa_set_form_security_key()
{
	if (qa_edge_cache_candidate()) {
		return; // codes on this page are made without a key (see qa_check_form_security_code)
	}
	qa_set_form_security_key_base();
}

// A code made for a visitor without a key cookie is accepted from a visitor who still has none
function qa_check_form_security_code($action, $value)
{
	if (is_string($value) && !isset($_COOKIE['qa_key']) && !qa_is_logged_in()) {
		$parts = explode('-', $value);
		if (count($parts) === 3 && (int) $parts[0] === 0) {
			$timestamp = (int) $parts[1];
			$now = (int) qa_opt('db_time');
			if ($timestamp <= $now && $timestamp >= $now - QA_FORM_EXPIRY_SECS
				&& hash_equals(strtolower(qa_calc_form_security_hash($action, $timestamp)), strtolower($parts[2]))) {
				return true;
			}
		}
	}
	return qa_check_form_security_code_base($action, $value);
}
