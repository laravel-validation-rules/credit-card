<?php

namespace LVR\CreditCard\Tests\Unit;

use Illuminate\Support\Facades\Validator;
use LVR\CreditCard\CardNumber;
use LVR\CreditCard\Cards\Card;
use LVR\CreditCard\Cards\Visa;
use LVR\CreditCard\Exceptions\CreditCardCharactersException;
use LVR\CreditCard\Exceptions\CreditCardChecksumException;
use LVR\CreditCard\Exceptions\CreditCardException;
use LVR\CreditCard\Exceptions\CreditCardLengthException;
use LVR\CreditCard\Exceptions\CreditCardPatternException;
use LVR\CreditCard\Factory;
use LVR\CreditCard\Tests\TestCase;

class CardTest extends TestCase
{
    /**
     * @test
     *
     * @dataProvider badStrings
     */
    public function it_expects_card_number($input)
    {
        $this->expectException(CreditCardException::class);

        Factory::makeFromNumber($input);
    }

    public static function badStrings()
    {
        return ['empty string' => [''], 'null' => [null]];
    }

    /** @test **/
    public function it_allows_spaces_in_card_numbers()
    {
        $this->assertInstanceOf(Card::class, Factory::makeFromNumber('4111 1111 1111 1111'));
    }

    /** @test **/
    public function it_checks_if_all_card_number_characters_are_numeric()
    {
        $this->expectException(CreditCardCharactersException::class);

        Factory::makeFromNumber('4111111x111111sss111');
    }

    /** @test **/
    public function it_returns_card_name()
    {
        $card = Factory::makeFromNumber('4111 1111 1111 1111');

        $this->assertEquals('visa', $card->name());
    }

    /** @test **/
    public function it_returns_card_brand()
    {
        $card = Factory::makeFromNumber('4111 1111 1111 1111');

        $this->assertEquals('Visa', $card->brand());
    }

    public function test_it_rejects_non_string_card_numbers_without_a_type_error()
    {
        foreach ([['4111111111111111'], null, 4111.5, true] as $input) {
            $this->assertTrue(
                Validator::make(['card_number' => $input], ['card_number' => [new CardNumber]])->fails()
            );
        }

        $this->expectException(CreditCardException::class);

        Factory::makeFromNumber(['4111111111111111']);
    }

    public function test_it_rejects_card_numbers_with_a_decimal_point_or_exponent()
    {
        foreach (['4.11111111111111', '4e11111111111111', '4111111111111.11'] as $input) {
            $this->assertTrue(
                Validator::make(['card_number' => $input], ['card_number' => [new CardNumber]])->fails()
            );

            try {
                Factory::makeFromNumber($input);
                $this->fail(sprintf('"%s" should be rejected', $input));
            } catch (CreditCardCharactersException $ex) {
                $this->assertSame('Card number contains invalid characters', $ex->getMessage());
            }
        }
    }

    public function test_it_never_leaks_the_card_number_in_exception_messages()
    {
        $cases = [
            'checksum' => ['4111111111111112', CreditCardChecksumException::class],
            'length' => ['41111111111', CreditCardLengthException::class],
            'characters' => ['4111-1111-1111-1111', CreditCardCharactersException::class],
            'pattern' => ['5555555555554444', CreditCardPatternException::class],
        ];

        foreach ($cases as $case => [$number, $exception]) {
            try {
                (new Visa)->setCardNumber($number);
                $this->fail(sprintf('%s: exception expected', $case));
            } catch (CreditCardException $ex) {
                $this->assertInstanceOf($exception, $ex, $case);
                $this->assertStringNotContainsString($number, $ex->getMessage(), $case);
                $this->assertStringNotContainsString(substr($number, -4), $ex->getMessage(), $case);
            }
        }
    }
}
