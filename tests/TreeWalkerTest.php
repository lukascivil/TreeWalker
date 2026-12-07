<?php

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TreeWalker::class)]
class TreeWalkerTest extends TestCase
{
    // -------------------------------------------------------------------------
    // getdiff
    // -------------------------------------------------------------------------

    public function testGetdiffSimpleStructs(): void
    {
        $treeWalker = new TreeWalker(array(
            "debug" => false,
            "returntype" => "array"
        ));

        $struct1 = array('1' => array('2' => '7', '3' => array('4' => '6')));
        $struct2 = array('1' => array('3' => array('4' => '5')));

        $expectedResult = array(
            'edited'  => array('1/3/4' => array('newvalue' => '5', 'oldvalue' => '6')),
            'new'     => array(),
            'removed' => array('1/2' => '7')
        );

        $this->assertEquals($expectedResult, $treeWalker->getdiff($struct2, $struct1, false));
    }

    public function testGetdiffWithArrayProperty(): void
    {
        $treeWalker = new TreeWalker(array(
            "debug" => false,
            "returntype" => "array"
        ));

        $struct1 = array('a' => 1, 'b' => array(array('c1' => 1), array('c2' => 2)));
        $struct2 = array('a' => 11, 'b' => array(array('c1' => 1), array('c2' => 22)));

        $expectedResult = array(
            'edited'  => array(
                'a'      => array('newvalue' => 11, 'oldvalue' => 1),
                'b/1/c2' => array('newvalue' => 22, 'oldvalue' => 2)
            ),
            'new'     => array(),
            'removed' => array()
        );

        $this->assertEquals($expectedResult, $treeWalker->getdiff($struct2, $struct1, false));
    }

    public function testGetdiffWithDifferentTypes(): void
    {
        $treeWalker = new TreeWalker(array(
            "debug" => false,
            "returntype" => "array"
        ));

        $struct1 = array('a' => 1, 'b' => array('c1' => 2), 'c' => 3);
        $struct2 = array('a' => '1', 'b' => 2, 'c' => true);

        $expectedResult = array(
            'edited'  => array(
                'a' => array('newvalue' => '1', 'oldvalue' => 1),
                'c' => array('newvalue' => true, 'oldvalue' => 3)
            ),
            'new'     => array('b' => 2),
            'removed' => array('b/c1' => 2)
        );

        $this->assertEquals($expectedResult, $treeWalker->getdiff($struct2, $struct1, false));
    }

    public function testGetdiffWithJsonInput(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff('{"a":1,"b":2}', '{"a":1,"b":3}', false);

        $this->assertArrayHasKey('edited', $result);
        $this->assertArrayHasKey('b', $result['edited']);
        $this->assertEquals(3, $result['edited']['b']['oldvalue']);
        $this->assertEquals(2, $result['edited']['b']['newvalue']);
    }

    public function testGetdiffWithObjectInput(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff((object)array('a' => 1, 'b' => 2), (object)array('a' => 1, 'b' => 3), false);

        $this->assertArrayHasKey('edited', $result);
        $this->assertArrayHasKey('b', $result['edited']);
    }

    public function testGetdiffSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(array('a' => array('b' => 1)), array('a' => array('b' => 2)), true);

        $this->assertArrayHasKey('edited', $result);
        $this->assertArrayHasKey('a', $result['edited']);
        $this->assertArrayHasKey('b', $result['edited']['a']);
    }

    public function testGetdiffReturnsJsonString(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $result = $treeWalker->getdiff(array('a' => 1), array('a' => 2), false);

        $this->assertIsString($result);
        $this->assertIsArray(json_decode($result, true));
    }

    public function testGetdiffReturnsObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "object"));

        $result = $treeWalker->getdiff(array('a' => 1), array('a' => 2), false);

        $this->assertIsObject($result);
        $this->assertObjectHasProperty('edited', $result);
    }

    // -------------------------------------------------------------------------
    // getDynamicallyValue
    // -------------------------------------------------------------------------

    public function testGetDynamicallyValueReturnsScalar(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => array('c' => 42)));

        $this->assertEquals(42, $treeWalker->getDynamicallyValue($struct, array('a', 'b', 'c')));
    }

    public function testGetDynamicallyValueReturnsNestedArray(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => array('x' => 1, 'y' => 2)));

        $this->assertEquals(array('x' => 1, 'y' => 2), $treeWalker->getDynamicallyValue($struct, array('a', 'b')));
    }

    public function testGetDynamicallyValueWithJsonInput(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertEquals(99, $treeWalker->getDynamicallyValue('{"a":{"b":99}}', array('a', 'b')));
    }

    // -------------------------------------------------------------------------
    // setDynamicallyValue
    // -------------------------------------------------------------------------

    public function testSetDynamicallyValueUpdatesNestedKey(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => 1));
        $result = $treeWalker->setDynamicallyValue($struct, array('a', 'b'), 99);

        $this->assertEquals(array('a' => array('b' => 99)), $result);
    }

    public function testSetDynamicallyValueDoesNotMutateOriginal(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => 1));
        $treeWalker->setDynamicallyValue($struct, array('a', 'b'), 99);

        $this->assertEquals(1, $struct['a']['b']);
    }

    // -------------------------------------------------------------------------
    // createDynamicallyObjects
    // -------------------------------------------------------------------------

    public function testCreateDynamicallyObjectsOnEmptyStruct(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->createDynamicallyObjects(array(), array('level1', 'level2'));

        $this->assertEquals(array('level1' => array('level2' => array())), $result);
    }

    public function testCreateDynamicallyObjectsAddsToExistingStruct(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('existing' => 1);
        $result = $treeWalker->createDynamicallyObjects($struct, array('new', 'path'));

        $this->assertArrayHasKey('existing', $result);
        $this->assertEquals(array(), $result['new']['path']);
    }

    // -------------------------------------------------------------------------
    // walker
    // -------------------------------------------------------------------------

    public function testWalkerModifiesValues(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => 1, 'b' => 2, 'c' => array('d' => 3));
        $result = $treeWalker->walker($struct, function (&$struct, $key, &$value) {
            if (is_int($value)) {
                $value = $value * 2;
            }
        });

        $this->assertEquals(array('a' => 2, 'b' => 4, 'c' => array('d' => 6)), $result);
    }

    public function testWalkerDeletesNode(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => 1, 'b' => 2, 'c' => 3);
        $result = $treeWalker->walker($struct, function (&$struct, $key, &$value) {
            if ($key === 'b') {
                unset($struct[$key]);
            }
        });

        $this->assertEquals(array('a' => 1, 'c' => 3), $result);
    }

    // -------------------------------------------------------------------------
    // structMerge
    // -------------------------------------------------------------------------

    public function testStructMergeFirstOverridesSecond(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct1 = array('a' => 1, 'b' => 2);
        $struct2 = array('b' => 99, 'c' => 3);

        $result = $treeWalker->structMerge($struct1, $struct2, false);

        $this->assertEquals(1, $result['a']);
        $this->assertEquals(2, $result['b']);
        $this->assertEquals(3, $result['c']);
    }

    public function testStructMergeSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            array('a' => array('b' => 1)),
            array('a' => array('c' => 2)),
            true
        );

        $this->assertArrayHasKey('a', $result);
        $this->assertArrayHasKey('b', $result['a']);
        $this->assertArrayHasKey('c', $result['a']);
    }

    public function testStructMergeKeepsIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            array('1' => '', 'x' => 1),
            array('1' => '255', '7' => 'seven'),
            false
        );

        $this->assertSame(array(1 => '', 7 => 'seven', 'x' => 1), $result);
    }

    public function testStructMergeIntegerLikeKeysJsonSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $struct1 = '{"casa":2,"cafeina":{"ss":{"ff":21,"ff1":22}},"oi2":5,"1":"","ss":"dddddf"}';
        $struct2 = '{"casa":1,"b":"5","cafeina":{"ss1":"1","ss2":"2"},"oi":5,"1":"255"}';

        $this->assertSame(
            '{"casa":2,"b":"5","cafeina":{"ss1":"1","ss2":"2","ss":{"ff":21,"ff1":22}},'
            . '"oi":5,"1":"","oi2":5,"ss":"dddddf"}',
            $treeWalker->structMerge($struct1, $struct2, true)
        );
    }

    public function testGetdiffKeepsIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(
            array('1' => '', '2' => 'new', 'a' => array('3' => 'x')),
            array('1' => '255', '9' => 'gone', 'a' => array('3' => 'y')),
            false
        );

        $this->assertSame(
            array(
                'new'     => array(2 => 'new'),
                'removed' => array(9 => 'gone'),
                'edited'  => array(
                    1     => array('oldvalue' => '255', 'newvalue' => ''),
                    'a/3' => array('oldvalue' => 'y', 'newvalue' => 'x'),
                ),
            ),
            $result
        );
    }

    // -------------------------------------------------------------------------
    // structMerge edge cases
    // -------------------------------------------------------------------------

    /**
     * @return array<string, array{0: array, 1: array, 2: array}>
     */
    public static function structMergeFlatProvider(): array
    {
        return array(
            'key "0" from struct1 wins' => array(
                array('0' => 'p1'),
                array('0' => 'p2', 'k' => 1),
                array(0 => 'p1', 'k' => 1),
            ),
            'negative integer-like key' => array(
                array('-1' => 'p1'),
                array('-1' => 'p2'),
                array(-1 => 'p1'),
            ),
            'integer-like keys only in struct2 are kept' => array(
                array('a' => 1),
                array('5' => 'x', '9' => 'y'),
                array(5 => 'x', 9 => 'y', 'a' => 1),
            ),
            'empty struct1' => array(
                array(),
                array('5' => 'x'),
                array(5 => 'x'),
            ),
            'empty struct2' => array(
                array('5' => 'x'),
                array(),
                array(5 => 'x'),
            ),
            'falsy values from struct1 still win' => array(
                array('1' => null, '2' => false, '3' => 0, '4' => ''),
                array('1' => 'a', '2' => 'b', '3' => 'c', '4' => 'd'),
                array(1 => null, 2 => false, 3 => 0, 4 => ''),
            ),
            'lists are merged index by index' => array(
                array('x' => array('a', 'b')),
                array('x' => array('c', 'd', 'e')),
                array('x/0' => 'a', 'x/1' => 'b', 'x/2' => 'e'),
            ),
            'deep path, struct1 wins only on the shared leaf' => array(
                array('a' => array('b' => array('c' => 1))),
                array('a' => array('b' => array('c' => 2, 'd' => 3))),
                array('a/b/c' => 1, 'a/b/d' => 3),
            ),
        );
    }

    #[DataProvider('structMergeFlatProvider')]
    public function testStructMergeFlatEdgeCases(array $struct1, array $struct2, array $expected): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame($expected, $treeWalker->structMerge($struct1, $struct2, false));
    }

    public function testStructMergeNestedIntegerLikeKeysSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            array('a' => array('1' => 'p1')),
            array('a' => array('1' => 'p2', '2' => 'q')),
            true
        );

        $this->assertSame(array('a' => array(1 => 'p1', 2 => 'q')), $result);
    }

    public function testStructMergeListsSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            array('x' => array('a', 'b')),
            array('x' => array('c', 'd', 'e')),
            true
        );

        $this->assertSame(array('x' => array('a', 'b', 'e')), $result);
    }

    public function testStructMergeScalarInStruct1OverridesNestedInStruct2(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(array('a' => 1), array('a' => array('b' => 2)), true);

        $this->assertSame(array('a' => 1), $result);
    }

    public function testStructMergeObjectInputWithIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            (object)array('1' => 'p1', 'n' => (object)array('2' => 'a')),
            (object)array('1' => 'p2', 'n' => (object)array('2' => 'b', '3' => 'c')),
            true
        );

        $this->assertSame(array(1 => 'p1', 'n' => array(2 => 'a', 3 => 'c')), $result);
    }

    public function testStructMergeJsonWithNonSequentialIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "object"));

        $result = $treeWalker->structMerge('{"10":"a","2":"b"}', '{"2":"c","3":"d"}', false);

        $this->assertEquals((object)array('2' => 'b', '3' => 'd', '10' => 'a'), $result);
    }

    public function testStructMergeDebugWithIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => true, "returntype" => "array"));

        $result = $treeWalker->structMerge(array('1' => 'p1'), array('1' => 'p2'), false);

        $this->assertSame('p1', $result[1]);
        $this->assertArrayHasKey('time', $result);
        $this->assertCount(2, $result);
    }

    public function testStructMergeReturnsProblemOnInvalidInput(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame(
            'the parameter is not a valid structure',
            $treeWalker->structMerge('not json', array('a' => 1), false)
        );
        $this->assertSame(
            'the parameter is not a valid structure',
            $treeWalker->structMerge(array('a' => 1), 'not json', false)
        );
    }

    // -------------------------------------------------------------------------
    // getdiff edge cases
    // -------------------------------------------------------------------------

    public function testGetdiffNestedIntegerLikeKeysSlashToObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(
            array('a' => array('1' => 'x', '2' => 'n')),
            array('a' => array('1' => 'y', '3' => 'r')),
            true
        );

        $this->assertSame(
            array(
                'new'     => array('a' => array(2 => 'n')),
                'removed' => array('a' => array(3 => 'r')),
                'edited'  => array('a' => array(1 => array('oldvalue' => 'y', 'newvalue' => 'x'))),
            ),
            $result
        );
    }

    public function testGetdiffIdenticalStructsWithIntegerLikeKeys(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('1' => 'x', '0' => array('2' => 'y'));

        $result = $treeWalker->getdiff($struct, $struct, false);

        $this->assertSame(array('new' => array(), 'removed' => array(), 'edited' => array()), $result);
    }

    public function testGetdiffDetectsTypeChangeStrictly(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(array('1' => 1), array('1' => '1'), false);

        $this->assertSame(array(1 => array('oldvalue' => '1', 'newvalue' => 1)), $result['edited']);
    }

    public function testGetdiffListsCompareIndexByIndex(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(array('x' => array('a', 'b')), array('x' => array('a', 'c', 'd')), false);

        $this->assertSame(
            array(
                'new'     => array(),
                'removed' => array('x/2' => 'd'),
                'edited'  => array('x/1' => array('oldvalue' => 'c', 'newvalue' => 'b')),
            ),
            $result
        );
    }

    // -------------------------------------------------------------------------
    // debug mode
    // -------------------------------------------------------------------------

    public function testDebugModeAddsTimeKey(): void
    {
        $treeWalker = new TreeWalker(array("debug" => true, "returntype" => "array"));

        $result = $treeWalker->getdiff(array('a' => 1), array('a' => 2), false);

        $this->assertArrayHasKey('time', $result);
        $this->assertStringContainsString('milliseconds', $result['time']);
    }

    public function testDebugModeWalker(): void
    {
        $treeWalker = new TreeWalker(array("debug" => true, "returntype" => "array"));

        $struct = array('a' => 1);
        $result = $treeWalker->walker($struct, function (&$struct, $key, &$value) {
        });

        $this->assertArrayHasKey('time', $result);
        $this->assertStringContainsString('milliseconds', $result['time']);
    }

    public function testDebugModeStructMerge(): void
    {
        $treeWalker = new TreeWalker(array("debug" => true, "returntype" => "array"));

        $result = $treeWalker->structMerge(array('a' => 1), array('b' => 2), false);

        $this->assertArrayHasKey('time', $result);
        $this->assertStringContainsString('milliseconds', $result['time']);
    }

    // -------------------------------------------------------------------------
    // error handling and edge cases
    // -------------------------------------------------------------------------

    public function testStudyTypeReturnsFalseOnInvalidInput(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(42, array('a' => 1), false);

        $this->assertEquals("the parameter is not a valid structure", $result);
    }

    public function testInvalidReturntype(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "invalid"));

        $result = $treeWalker->getdiff(array('a' => 1), array('a' => 2), false);

        $this->assertEquals("returntype is not valid!", $result);
    }

    public function testGetDynamicallyValueKeyNotFound(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => 1));
        $result = $treeWalker->getDynamicallyValue($struct, array('a', 'nonexistent'));

        $this->assertStringContainsString('error', $result);
    }

    public function testSetDynamicallyValueKeyNotFound(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $struct = array('a' => array('b' => 1));
        $result = $treeWalker->setDynamicallyValue($struct, array('nonexistent', 'b'), 99);

        $this->assertEquals(array('a' => array('b' => 1)), $result);
    }

    public function testGetdiffWithNonEmptyNestedObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $obj1 = new stdClass();
        $obj1->x = 1;
        $obj2 = new stdClass();
        $obj2->x = 2;

        $result = $treeWalker->getdiff(array('a' => $obj1), array('a' => $obj2), false);

        $this->assertArrayHasKey('a/x', $result['edited']);
    }

    public function testGetdiffWithEmptyNestedObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->getdiff(array('a' => new stdClass()), array('a' => new stdClass()), false);

        $this->assertEquals(array(), $result['new']);
        $this->assertEquals(array(), $result['removed']);
        $this->assertEquals(array(), $result['edited']);
    }

    // -------------------------------------------------------------------------
    // structMerge: a value in struct1 replaces struct2's whole subtree
    // -------------------------------------------------------------------------

    public function testStructMergeNestedInStruct1OverridesScalarInStruct2(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame(
            array('a' => array('b' => 2)),
            $treeWalker->structMerge(array('a' => array('b' => 2)), array('a' => 1), true)
        );
        $this->assertSame(
            array('a/b' => 2),
            $treeWalker->structMerge(array('a' => array('b' => 2)), array('a' => 1), false)
        );
    }

    public function testStructMergeScalarInStruct1DropsNestedPathsOfStruct2(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame(
            array('a' => 1),
            $treeWalker->structMerge(array('a' => 1), array('a' => array('b' => 2)), false)
        );
    }

    public function testStructMergeDeepConflictKeepsUnrelatedStruct2Paths(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $result = $treeWalker->structMerge(
            array('a' => array('b' => array('c' => 1))),
            array('a' => array('b' => 5, 'd' => 6)),
            true
        );

        $this->assertSame(array('a' => array('d' => 6, 'b' => array('c' => 1))), $result);
    }

    public function testStructMergeEmptyContainerConflicts(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame(
            array('a' => array()),
            $treeWalker->structMerge(array('a' => array()), array('a' => array('b' => 1)), false)
        );
        $this->assertSame(
            array('a/b' => 1),
            $treeWalker->structMerge(array('a' => array('b' => 1)), array('a' => array()), false)
        );
    }

    public function testStructMergeKeyPrefixIsNotAPathConflict(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame(
            array('a/c' => 2, 'ab' => 1),
            $treeWalker->structMerge(array('ab' => 1), array('a' => array('c' => 2)), false)
        );
    }

    // -------------------------------------------------------------------------
    // JSON / object output keeps objects with integer-like keys as objects
    // -------------------------------------------------------------------------

    public function testStructMergeJsonKeepsObjectWithZeroKey(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame('{"0":"a","1":"c"}', $treeWalker->structMerge('{"0":"a"}', '{"0":"b","1":"c"}', false));
        $this->assertSame('{"0":"a","1":"c"}', $treeWalker->structMerge('{"0":"a"}', '{"0":"b","1":"c"}', true));
        $this->assertSame(
            '{"m":{"0":"a"}}',
            $treeWalker->structMerge('{"m":{"0":"a"}}', '{"m":{"0":"b"}}', true)
        );
    }

    public function testStructMergeJsonKeepsRealLists(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame(
            '{"x":["a","b","e"]}',
            $treeWalker->structMerge('{"x":["a","b"]}', '{"x":["c","d","e"]}', true)
        );
        $this->assertSame('["a","c"]', $treeWalker->structMerge('["a"]', '["b","c"]', true));
    }

    public function testStructMergeJsonFlatOutputIsAlwaysAnObject(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame('{"0":"a","1":"c"}', $treeWalker->structMerge('["a"]', '["b","c"]', false));
        $this->assertSame('{}', $treeWalker->structMerge('{}', '{}', false));
    }

    public function testStructMergeJsonKeepsEmptyObjectsAndEmptyLists(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame('{"f":[],"e":{}}', $treeWalker->structMerge('{"e":{}}', '{"f":[]}', true));
        $this->assertSame('{"f":[],"e":{}}', $treeWalker->structMerge('{"e":{}}', '{"f":[]}', false));
    }

    public function testStructMergeObjectReturnTypeKeepsZeroKey(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "object"));

        $result = $treeWalker->structMerge('{"0":"a"}', '{}', true);

        $this->assertInstanceOf(stdClass::class, $result);
        $this->assertEquals((object)array('0' => 'a'), $result);
    }

    public function testGetdiffJsonSectionsAreAlwaysObjects(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame(
            '{"new":{},"removed":{},"edited":{"0":{"oldvalue":"b","newvalue":"a"}}}',
            $treeWalker->getdiff('{"0":"a"}', '{"0":"b"}', false)
        );
        $this->assertSame(
            '{"new":{},"removed":{},"edited":{"m":{"0":{"oldvalue":"b","newvalue":"a"}}}}',
            $treeWalker->getdiff('{"m":{"0":"a"}}', '{"m":{"0":"b"}}', true)
        );
    }

    public function testGetdiffObjectReturnTypeSectionsAreObjects(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "object"));

        $result = $treeWalker->getdiff('{"0":"a"}', '{"0":"a"}', false);

        $this->assertInstanceOf(stdClass::class, $result->new);
        $this->assertInstanceOf(stdClass::class, $result->removed);
        $this->assertInstanceOf(stdClass::class, $result->edited);
    }

    // -------------------------------------------------------------------------
    // Regressions found by differential fuzzing of the 2.0 semantics
    // -------------------------------------------------------------------------

    public function testStructMergeNestedKeepsListOrderWhenStruct1WinsAnElement(): void
    {
        $json = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));
        $array = new TreeWalker(array("debug" => false, "returntype" => "array"));

        $this->assertSame('[{"a":1},6]', $json->structMerge('[{"a":1}]', '[5,6]', true));
        $this->assertSame('[["0"],[]]', $json->structMerge('[["0"]]', '[[],[]]', true));
        $this->assertSame('{"x":[[],3]}', $json->structMerge('{"x":[[]]}', '{"x":[{"1":null},3]}', true));
        // struct1's kind wins: a list in struct1 stays a list even if struct2 has an object there.
        $this->assertSame('[[],"1"]', $json->structMerge('[[]]', '{"1":"1"}', true));
        $this->assertSame(
            array(array('a' => 1), 6),
            $array->structMerge(array(array('a' => 1)), array(5, 6), true)
        );
    }

    public function testStructMergeFlatOutputUnaffectedByListOrder(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame('{"1":6,"0\/a":1}', $treeWalker->structMerge('[{"a":1}]', '[5,6]', false));
    }

    public function testGetdiffEditedKeepsEmptyObjectKindPerSide(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame(
            '{"new":{},"removed":{},"edited":{"0":{"oldvalue":{},"newvalue":0}}}',
            $treeWalker->getdiff('[0]', '[{}]', false)
        );
        $this->assertSame(
            '{"new":{"1":3},"removed":{},"edited":{"0":{"oldvalue":1,"newvalue":{}}}}',
            $treeWalker->getdiff('[{},3]', '[1]', false)
        );
    }

    public function testGetdiffNewAndRemovedUseTheirOwnSideKinds(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame(
            '{"new":{"x\/y":1},"removed":{"x":[]},"edited":{}}',
            $treeWalker->getdiff('{"x":{"y":1}}', '{"x":[]}', false)
        );
        $this->assertSame(
            '{"new":{"x":[]},"removed":{"x\/y":1},"edited":{}}',
            $treeWalker->getdiff('{"x":[]}', '{"x":{"y":1}}', false)
        );
    }

    public function testGetdiffNestedSectionsAreObjectTreesWithLeafKindsKept(): void
    {
        $treeWalker = new TreeWalker(array("debug" => false, "returntype" => "jsonstring"));

        $this->assertSame(
            '{"new":{},"removed":{},"edited":{"m":{"0":{"oldvalue":{},"newvalue":0}}}}',
            $treeWalker->getdiff('{"m":[0]}', '{"m":[{}]}', true)
        );
        $this->assertSame(
            '{"new":{"x":{"1":"w"}},"removed":{},"edited":{"x":{"0":{"oldvalue":"q","newvalue":"z"}}}}',
            $treeWalker->getdiff('{"x":["z","w"]}', '{"x":["q"]}', true)
        );
        $this->assertSame(
            '{"new":{"a":{"e":[]}},"removed":{"a":{"o":{}}},"edited":{}}',
            $treeWalker->getdiff('{"a":{"e":[]}}', '{"a":{"o":{}}}', true)
        );
    }
}
