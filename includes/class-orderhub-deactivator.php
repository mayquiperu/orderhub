<?php
defined( 'ABSPATH' ) || exit;

class OrderHub_Deactivator {
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
