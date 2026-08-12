<?php
/**
 * Thinkery
 *
 * @package Thinkery
 */

/**
 * This is the class for the Thinkery Plugin.
 *
 * @package Thinkery
 * @author Alex Kirk
 */
class Thinkery {
	/**
	 * Initialize the plugin
	 */
	public static function init() {
		static::get_instance();
	}

	/**
	 * A reference to the Thinkery_Admin object.
	 *
	 * @var Thinkery_Admin
	 */
	public $admin;

	/**
	 * A reference to the Thinkery_Frontend object.
	 *
	 * @var Thinkery_Frontend
	 */
	public $frontend;

	/**
	 * A reference to the Thinkery_Importer object.
	 *
	 * @var Thinkery_Importer
	 */
	public $importer;

	/**
	 * A reference to the Thinkery_Rest object.
	 *
	 * @var Thinkery_Rest
	 */
	public $rest;

	/**
	 * A reference to the Thinkery_Things object.
	 *
	 * @var Thinkery_Things
	 */
	public $things;

	/**
	 * Get the class singleton
	 *
	 * @return Thinkery A class instance.
	 */
	public static function get_instance() {
		static $instance;
		if ( ! isset( $instance ) ) {
			$self     = get_called_class();
			$instance = new $self();
		}
		return $instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->admin = new Thinkery_Admin( $this );
		$this->frontend = new Thinkery_Frontend( $this );
		$this->importer = new Thinkery_Importer( $this );
		$this->rest = new Thinkery_Rest( $this );
		$this->things = new Thinkery_Things( $this );
	}
}
