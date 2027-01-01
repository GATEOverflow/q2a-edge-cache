<?php

class qa_html_theme_layer extends qa_html_theme_base
{
	// pages that look the same to every logged-out visitor
	private static $edge_cache_templates = array('home', 'qa', 'questions', 'question', 'unanswered', 'tags', 'tag', 'categories', 'category', 'blog');

	public function finish()
	{
		qa_html_theme_base::finish();
		if (headers_sent() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || qa_opt('q2a_edge_cache_off')) {
			return;
		}
		$setsCookie = false;
		foreach (headers_list() as $header) {
			$setsCookie = $setsCookie || stripos($header, 'Set-Cookie:') === 0;
		}
		$shareable = function_exists('qa_edge_cache_candidate') && qa_edge_cache_candidate()
			&& !$setsCookie && !qa_is_logged_in() && http_response_code() === 200
			&& in_array($this->template, self::$edge_cache_templates, true) && empty($this->content['error']);
		if (isset($_SERVER['HTTP_X_EDGE_CACHE_TEST'])) {
			// diagnostics for requests made with the test token
			header('X-Edge-Cache-Template: ' . $this->template . ($setsCookie ? ' sets-cookie' : '') . ' status-' . http_response_code());
		}
		header_remove('Expires');
		// the page is output-buffered, so headers can still be set here
		header($shareable ? 'Cache-Control: public, max-age=0, s-maxage=600' : 'Cache-Control: private, no-store');
	}
}
