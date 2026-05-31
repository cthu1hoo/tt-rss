<?php

final class ControlsTest extends \PHPUnit\Framework\TestCase
{
    // ------------------------------------------------------------------------
    // attributes_to_string
    // ------------------------------------------------------------------------

    public function test_attributes_to_string_empty(): void
    {
        $this->assertEquals('', Controls\attributes_to_string([]));
    }

    public function test_attributes_to_string_single(): void
    {
        $this->assertEquals('data-foo="bar"', Controls\attributes_to_string(['data-foo' => 'bar']));
    }

    public function test_attributes_to_string_multiple(): void
    {
        $result = Controls\attributes_to_string([
            'class' => 'btn',
            'data-id' => '123',
            'title' => 'Click me',
        ]);

        $this->assertStringContainsString('class="btn"', $result);
        $this->assertStringContainsString('data-id="123"', $result);
        $this->assertStringContainsString('title="Click me"', $result);
    }

    public function test_attributes_to_string_escapes_html(): void
    {
        $result = Controls\attributes_to_string([
            'data-desc' => 'A & "B" <C>',
        ]);

        $this->assertEquals('data-desc="A &amp; &quot;B&quot; &lt;C&gt;"', $result);
    }

    public function test_attributes_to_string_disabled_true(): void
    {
        // sql_bool_to_bool("t") returns true, so disabled attribute is included
        $result = Controls\attributes_to_string(['disabled' => 't']);
        $this->assertStringContainsString('disabled="t"', $result);
    }

    public function test_attributes_to_string_disabled_false(): void
    {
        // sql_bool_to_bool("f") returns false, so disabled attribute is skipped
        $result = Controls\attributes_to_string(['disabled' => 'f']);
        $this->assertStringNotContainsString('disabled', $result);
    }

    public function test_attributes_to_string_disabled_empty_string(): void
    {
        // sql_bool_to_bool("") returns false (empty string is falsy), so disabled is skipped
        $result = Controls\attributes_to_string(['disabled' => '']);
        $this->assertStringNotContainsString('disabled', $result);
    }

    public function test_attributes_to_string_escapes_key(): void
    {
        $result = Controls\attributes_to_string(['"><script>alert(1)</script>' => 'value']);

        $this->assertStringContainsString('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    // ------------------------------------------------------------------------
    // hidden_tag
    // ------------------------------------------------------------------------

    public function test_hidden_tag_basic(): void
    {
        $result = Controls\hidden_tag('op', 'Article-setScore');

        $this->assertStringContainsString('<input', $result);
        $this->assertStringContainsString('dojoType="dijit.form.TextBox"', $result);
        $this->assertStringContainsString('style="display : none"', $result);
        $this->assertStringContainsString('name="op"', $result);
        $this->assertStringContainsString('value="Article-setScore"', $result);
    }

    public function test_hidden_tag_with_extra_attributes(): void
    {
        $result = Controls\hidden_tag('id', '42', ['data-extra' => 'test']);

        $this->assertStringContainsString('name="id"', $result);
        $this->assertStringContainsString('value="42"', $result);
        $this->assertStringContainsString('data-extra="test"', $result);
    }

    public function test_hidden_tag_escapes_values(): void
    {
        $result = Controls\hidden_tag('name', 'A & "B"', ['data-val' => 'X <Y>']);

        $this->assertStringContainsString('name="name"', $result);
        $this->assertStringContainsString('value="A &amp; &quot;B&quot;"', $result);
        $this->assertStringContainsString('data-val="X &lt;Y&gt;"', $result);
    }

    // ------------------------------------------------------------------------
    // button_tag
    // ------------------------------------------------------------------------

    public function test_button_tag_basic(): void
    {
        $result = Controls\button_tag('Submit', 'submit');

        $this->assertStringContainsString('<button', $result);
        $this->assertStringContainsString('dojoType="dijit.form.Button"', $result);
        $this->assertStringContainsString('type="submit"', $result);
        $this->assertStringContainsString('Submit</button>', $result);
    }

    public function test_button_tag_with_attributes(): void
    {
        $result = Controls\button_tag('Click', 'button', ['class' => 'my-btn', 'id' => 'btn-1']);

        $this->assertStringContainsString('class="my-btn"', $result);
        $this->assertStringContainsString('id="btn-1"', $result);
    }

    public function test_button_tag_escapes_value_and_type(): void
    {
        $result = Controls\button_tag('<script>alert(1)</script>', 'sub"mit');

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $result);
        $this->assertStringContainsString('type="sub&quot;mit"', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    public function test_button_tag_with_icon(): void
    {
        $result = Controls\button_tag('Enable', 'button', ['icon' => 'check']);

        $this->assertStringContainsString('<i class="material-icons">check</i>', $result);
        $this->assertStringContainsString('Enable</button>', $result);
    }

    public function test_button_tag_icon_escapes_name(): void
    {
        $result = Controls\button_tag('Click', 'button', ['icon' => '<script>alert(1)</script>']);

        $this->assertStringContainsString('&lt;script&gt;', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    public function test_button_tag_icon_only(): void
    {
        $result = Controls\button_tag('', 'button', ['icon' => 'refresh']);

        $this->assertStringContainsString('<i class="material-icons">refresh</i>', $result);
    }

    // ------------------------------------------------------------------------
    // input_tag
    // ------------------------------------------------------------------------

    public function test_input_tag_basic(): void
    {
        $result = Controls\input_tag('username', 'admin');

        $this->assertStringContainsString('<input', $result);
        $this->assertStringContainsString('dojoType=\'dijit.form.TextBox\'', $result);
        $this->assertStringContainsString('name="username"', $result);
        $this->assertStringContainsString('type="text"', $result);
        $this->assertStringContainsString('value="admin"', $result);
    }

    public function test_input_tag_with_type(): void
    {
        $result = Controls\input_tag('password', '', 'password');

        $this->assertStringContainsString('type="password"', $result);
    }

    public function test_input_tag_with_existing_dojo_type(): void
    {
        $result = Controls\input_tag('qty', '5', 'text', ['dojoType' => 'dijit.form.NumberSpinner']);

        $this->assertStringContainsString('dojoType="dijit.form.NumberSpinner"', $result);
        // Should not add a second dojoType
        $this->assertEquals(1, substr_count($result, 'dojoType'));
    }

    public function test_input_tag_with_id(): void
    {
        $result = Controls\input_tag('email', '', 'text', [], 'email-input');

        $this->assertStringContainsString('id="email-input"', $result);
    }

    public function test_input_tag_escapes_name_and_value(): void
    {
        $result = Controls\input_tag('name<>', 'val&ue');

        $this->assertStringContainsString('name="name&lt;&gt;"', $result);
        $this->assertStringContainsString('value="val&amp;ue"', $result);
    }

    public function test_input_tag_escapes_type(): void
    {
        $result = Controls\input_tag('test', '', 'text" onfocus="alert(1)');

        $this->assertStringContainsString('type="text&quot; onfocus=&quot;alert(1)"', $result);
        $this->assertStringNotContainsString('onfocus="', $result);
    }

    // ------------------------------------------------------------------------
    // number_spinner_tag
    // ------------------------------------------------------------------------

    public function test_number_spinner_tag_basic(): void
    {
        $result = Controls\number_spinner_tag('count', '10');

        $this->assertStringContainsString('<input', $result);
        $this->assertStringContainsString('dojoType=', $result);
        $this->assertStringContainsString('dijit.form.NumberSpinner', $result);
        $this->assertStringContainsString('name="count"', $result);
        $this->assertStringContainsString('value="10"', $result);
        $this->assertStringContainsString('type="text"', $result);
    }

    public function test_number_spinner_tag_with_attributes(): void
    {
        $result = Controls\number_spinner_tag('qty', '5', ['min' => 0, 'max' => 100]);

        $this->assertStringContainsString('min="0"', $result);
        $this->assertStringContainsString('max="100"', $result);
    }

    // ------------------------------------------------------------------------
    // submit_tag
    // ------------------------------------------------------------------------

    public function test_submit_tag_basic(): void
    {
        $result = Controls\submit_tag('Save');

        $this->assertStringContainsString('<button', $result);
        $this->assertStringContainsString('type="submit"', $result);
        $this->assertStringContainsString('class="alt-primary"', $result);
        $this->assertStringContainsString('Save</button>', $result);
    }

    // ------------------------------------------------------------------------
    // cancel_dialog_tag
    // ------------------------------------------------------------------------

    public function test_cancel_dialog_tag_basic(): void
    {
        $result = Controls\cancel_dialog_tag('Cancel');

        $this->assertStringContainsString('<button', $result);
        $this->assertStringContainsString('type=""', $result);
        $this->assertStringContainsString('Cancel</button>', $result);
        $this->assertStringContainsString('onclick="App.dialogOf(this).hide()"', $result);
    }

    // ------------------------------------------------------------------------
    // icon
    // ------------------------------------------------------------------------

    public function test_icon_basic(): void
    {
        $result = Controls\icon('home');

        $this->assertStringContainsString('<i class="material-icons"', $result);
        $this->assertStringContainsString('home</i>', $result);
    }

    public function test_icon_with_attributes(): void
    {
        $result = Controls\icon('delete', ['style' => 'color:red;']);

        $this->assertStringContainsString('class="material-icons"', $result);
        $this->assertStringContainsString('style="color:red;"', $result);
        $this->assertStringContainsString('delete</i>', $result);
    }

    public function test_icon_xss(): void
    {
        // Ensure user-controlled icon names cannot inject arbitrary HTML/JS
        $result = Controls\icon('<script>alert(1)</script>');

        $this->assertStringContainsString('&lt;script&gt;', $result);
        $this->assertStringContainsString('&lt;/script&gt;', $result);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('</script>', $result);
        $this->assertStringContainsString('<i class="material-icons"', $result);
        $this->assertStringContainsString('</i>', $result);
    }

    // ------------------------------------------------------------------------
    // select_tag
    // ------------------------------------------------------------------------

    public function test_select_tag_basic(): void
    {
        $result = Controls\select_tag('status', 'Active', ['active' => 'Active', 'inactive' => 'Inactive']);

        $this->assertStringContainsString('<select', $result);
        $this->assertStringContainsString('dojoType=', $result);
        $this->assertStringContainsString('fox.form.Select', $result);
        $this->assertStringContainsString('name="status"', $result);
        $this->assertStringContainsString('>Active</option>', $result);
        $this->assertStringContainsString('selected="selected"', $result);
        $this->assertStringContainsString('</select>', $result);
    }

    public function test_select_tag_no_selection(): void
    {
        $result = Controls\select_tag('status', '', ['active' => 'Active', 'inactive' => 'Inactive']);

        $this->assertStringNotContainsString('selected="selected"', $result);
    }

    public function test_select_tag_escapes_values(): void
    {
        $result = Controls\select_tag('opt', 'X', ['A & B' => 'Value & More', 'C' => 'C']);

        $this->assertStringContainsString('&amp;', $result);
    }

    // ------------------------------------------------------------------------
    // select_hash
    // ------------------------------------------------------------------------

    public function test_select_hash_basic(): void
    {
        $result = Controls\select_hash('label', '2', ['1' => 'Label A', '2' => 'Label B']);

        $this->assertStringContainsString('<select', $result);
        $this->assertStringContainsString('dojoType=\'fox.form.Select\'', $result);
        $this->assertStringContainsString('name="label"', $result);
        $this->assertStringContainsString('value="2"', $result);
        $this->assertStringContainsString('selected="selected"', $result);
    }

    public function test_select_hash_string_key(): void
    {
        $result = Controls\select_hash('type', 'admin', ['user' => 'User', 'admin' => 'Administrator']);

        $this->assertStringContainsString('value="admin"', $result);
        $this->assertStringContainsString('selected="selected"', $result);
    }

    public function test_select_hash_no_selection(): void
    {
        $result = Controls\select_hash('label', '99', ['1' => 'Label A', '2' => 'Label B']);

        $this->assertStringNotContainsString('selected="selected"', $result);
    }

    // ------------------------------------------------------------------------
    // checkbox_tag
    // ------------------------------------------------------------------------

    public function test_checkbox_tag_unchecked(): void
    {
        $result = Controls\checkbox_tag('enabled', false);

        $this->assertStringContainsString('<input', $result);
        $this->assertStringContainsString("dojoType='dijit.form.CheckBox'", $result);
        $this->assertStringContainsString('name="enabled"', $result);
        $this->assertStringNotContainsString('checked', $result);
    }

    public function test_checkbox_tag_checked(): void
    {
        $result = Controls\checkbox_tag('enabled', true);

        $this->assertStringContainsString('checked', $result);
    }

    public function test_checkbox_tag_with_value(): void
    {
        $result = Controls\checkbox_tag('option', false, 'yes_value');

        $this->assertStringContainsString('value="yes_value"', $result);
    }

    public function test_checkbox_tag_with_id(): void
    {
        $result = Controls\checkbox_tag('agree', false, '', [], 'agree-checkbox');

        $this->assertStringContainsString('id="agree-checkbox"', $result);
    }

    public function test_checkbox_tag_empty_value(): void
    {
        $result = Controls\checkbox_tag('flag', false, '');

        $this->assertStringNotContainsString('value=', $result);
    }
}
