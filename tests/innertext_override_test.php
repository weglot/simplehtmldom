<?php
require_once __DIR__ . '/../src/simple_html_dom.php';
use PHPUnit\Framework\TestCase;

/**
 * Assigning innertext must replace the content of a node, without dropping
 * what follows its first child on load and without duplicating its children.
 */
class innertext_override_test extends TestCase {
	private $dom;

	protected function setUp()
	{
		$this->dom = new simple_html_dom();
	}

	protected function tearDown()
	{
		$this->dom->clear();
		unset($this->dom);
	}

	public function test_save_keeps_content_after_the_first_child()
	{
		$html = '<div><p>Hello <b>x</b> end</p><span>Plain</span></div>';

		$this->dom->load($html);

		$this->assertEquals($html, $this->dom->save());
		$this->assertEquals('Hello <b>x</b> end', $this->dom->find('p', 0)->innertext);
	}

	public function test_assigned_html_replaces_children_without_escaping()
	{
		$this->dom->load('<div><p>Hello <b>x</b> end</p></div>');

		$this->dom->find('p', 0)->innertext = 'Bonjour <b>x</b> fin';

		$this->assertEquals('<div><p>Bonjour <b>x</b> fin</p></div>', $this->dom->save());
		$this->assertEquals('Bonjour <b>x</b> fin', $this->dom->find('p', 0)->innertext);
	}

	public function test_assigned_html_on_element_with_leading_text_only()
	{
		$this->dom->load('<div><span>Plain</span></div>');

		$this->dom->find('span', 0)->innertext = 'Simple <i>text</i>';

		$this->assertEquals('<div><span>Simple <i>text</i></span></div>', $this->dom->save());
	}

	public function test_assigned_html_on_empty_element()
	{
		$this->dom->load('<div><p></p></div>');

		$this->dom->find('p', 0)->innertext = 'Vide <i>avant</i>';

		$this->assertEquals('<div><p>Vide <i>avant</i></p></div>', $this->dom->save());
	}

	public function test_assigned_text_node_after_a_child()
	{
		$this->dom->load('<div><b>x</b>tail</div>');

		$nodes = $this->dom->find('text');
		$tail = end($nodes);
		$this->assertEquals('tail', $tail->innertext);

		$tail->innertext = 'queue';

		$this->assertEquals('<div><b>x</b>queue</div>', $this->dom->save());
	}

	public function test_assigned_text_node_between_two_children()
	{
		// Text before the first child is the element's leading text, not a
		// text node: only text after a child element is a text node.
		$this->dom->load('<i>a<u>u</u>mid<s>s</s></i>');

		$nodes = $this->dom->find('i', 0)->nodes;
		$this->assertEquals(HDOM_TYPE_TEXT, $nodes[1]->nodetype);

		$nodes[1]->innertext = 'milieu';

		$this->assertEquals('<i>a<u>u</u>milieu<s>s</s></i>', $this->dom->save());
	}

	public function test_plaintext_reflects_the_assigned_value()
	{
		$this->dom->load('<p>Hello <b>x</b> end</p>');

		$this->dom->find('p', 0)->innertext = 'Bonjour';

		$this->assertEquals('Bonjour', $this->dom->find('p', 0)->plaintext);
	}

	public function test_assigned_parent_wins_over_assigned_child()
	{
		$this->dom->load('<div><p>Hello <b>x</b> end</p></div>');

		$this->dom->find('b', 0)->innertext = 'child';
		$this->dom->find('p', 0)->innertext = 'parent';

		$this->assertEquals('<div><p>parent</p></div>', $this->dom->save());
	}

	public function test_assigned_child_is_rendered_when_parent_is_untouched()
	{
		$this->dom->load('<div><p>Hello <b>x</b> end</p></div>');

		$this->dom->find('b', 0)->innertext = 'y';

		$this->assertEquals('<div><p>Hello <b>y</b> end</p></div>', $this->dom->save());
	}

	public function test_raw_text_element_assignment_is_not_escaped()
	{
		$this->dom->load('<div><script>var a = 1;</script></div>');

		$this->dom->find('script', 0)->innertext = 'var a = "<b>";';

		$this->assertEquals('<div><script>var a = "<b>";</script></div>', $this->dom->save());
	}

	public function test_assigned_empty_string_empties_the_element()
	{
		$this->dom->load('<div><p>Hello <b>x</b> end</p></div>');

		$this->dom->find('p', 0)->innertext = '';

		$this->assertEquals('<div><p></p></div>', $this->dom->save());
	}

	public function test_assignment_on_br_renders_nothing()
	{
		$this->dom->load('<p>a<br>b</p>');

		$this->dom->find('br', 0)->innertext = 'x';

		$this->assertEquals('<p>a<br>b</p>', $this->dom->save());
	}

	/**
	 * Known gap, not a goal: plaintext returns the assigned value as is, tags
	 * and entities included.
	 */
	public function test_plaintext_keeps_markup_of_the_assigned_value_known_gap()
	{
		$this->dom->load('<p>Hello</p>');

		$this->dom->find('p', 0)->innertext = 'A <b>B</b> &amp; C';

		$this->assertEquals('A <b>B</b> &amp; C', $this->dom->find('p', 0)->plaintext);
	}

	/**
	 * Known gap, not a goal: the getter returns the leading text decoded while
	 * the setter takes HTML, so appending (->innertext .= ...) turns escaped
	 * leading text into markup. Same root cause as text being stored decoded
	 * on load. Pinned here so that the fix flips this test.
	 */
	public function test_append_decodes_leading_text_known_gap()
	{
		$this->dom->load('<div>a &lt;s&gt;<b>y</b></div>');

		$this->dom->find('div', 0)->innertext .= '<i>z</i>';

		$this->assertEquals('<div>a <s><b>y</b><i>z</i></div>', $this->dom->save());
	}

	/**
	 * Known gap, not a goal: leading text is entity-decoded on load and
	 * re-encoded with htmlentities on save, so non-ASCII characters come back
	 * as named entities. Pinned here so that a change is noticed.
	 */
	public function test_non_ascii_leading_text_is_reencoded_known_gap()
	{
		$this->dom->load('<p>Café<b>x</b></p>');

		$this->assertEquals('<p>Caf&eacute;<b>x</b></p>', $this->dom->save());
	}
}
