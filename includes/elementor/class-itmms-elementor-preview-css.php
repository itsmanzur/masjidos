<?php
/**
 * CSS of a design that is not saved on any page.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ITMMS_Elementor_Preview_CSS
 */
final class ITMMS_Elementor_Preview_CSS extends \Elementor\Core\Files\CSS\Post {

	/** @var array<int,array<string,mixed>> Elements of the design. */
	private $elements;

	/**
	 * @param array<int,array<string,mixed>> $elements Elements.
	 */
	public function __construct( array $elements ) {
		$this->elements = $elements;
		parent::__construct( 0 );
	}

	/**
	 * A name of its own, as Elementor looks up the page settings for the CSS of a post.
	 */
	public function get_name() {
		return 'masjidos-design';
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	protected function get_data() {
		return $this->elements;
	}
}
