<?php

/*
The MIT License (MIT)

Copyright (c) [2016] [LUCAS CORDEIRO DA SILVA]

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
*/

class TreeWalker
{
    private $config = array(
        "debug" => false,
        "returntype" => "jsonstring"
    );

    private $typeToWork = "array";
    private $timeStart = 0;
    private $timeEnd = 0;

    /**
     * @param array $config
     */
    public function __construct($config)
    {
        $config = array_change_key_case($config, CASE_LOWER);

        $this->config = array_merge($this->config, $config);
    }

    /**
     * @param  \stdClass|string|array $struct
     * @param  array                  $keypathArray
     * @return \stdClass|string|array
     */
    public function getDynamicallyValue($struct, $keypathArray)
    {
        if (!$this->studyType($struct, $problem)) {
            return $problem;
        }

        $getDynamically = function ($structAssocarray, $keypathArray) use (&$getDynamically) {
            if (empty($keypathArray)) {
                return $structAssocarray;
            }

            $key = array_shift($keypathArray);

            if (is_array($structAssocarray)) {
                if (array_key_exists($key, $structAssocarray)) {
                    return $getDynamically($structAssocarray[$key], $keypathArray);
                } else {
                    return '{"error": "Error, some key does not exist!"}';
                }
            }
        };

        $value = $getDynamically($struct, $keypathArray);

        return $this->returnTypeConvert($value);
    }

    /**
     * @param  \stdClass|string|array $struct
     * @param  array                  $keypathArray
     * @param  mixed                  $value
     * @return \stdClass|string|array
     */
    public function setDynamicallyValue($struct, $keypathArray, $value = "")
    {
        if (!$this->studyType($struct, $problem)) {
            return $problem;
        }

        $setDynamically = function (&$structAssocarray, $keypathArray, $value) use (&$setDynamically) {
            if (count($keypathArray) === 1) {
                $structAssocarray[$keypathArray[0]] = $value;
                return;
            }

            $key = array_shift($keypathArray);

            if (is_array($structAssocarray)) {
                if (array_key_exists($key, $structAssocarray)) {
                    return $setDynamically($structAssocarray[$key], $keypathArray, $value);
                } else {
                    return '{"error": "Error, some key does not exist!"}';
                }
            }
        };

        $setDynamically($struct, $keypathArray, $value);

        return $this->returnTypeConvert($struct);
    }

    /**
     * @param  array|string|\stdClass $struct
     * @param  array                  $keypathArray
     * @return array|string|\stdClass
     */
    public function createDynamicallyObjects($struct, $keypathArray)
    {
        if (!$this->studyType($struct, $problem)) {
            return $problem;
        }

        $pathString = "";

        for ($i = 0; $i < count($keypathArray); $i++) {
            $key = $keypathArray[$i];
            $pathString .= $key . "/";
        }

        $this->accessDynamically($pathString, $struct);
        return $this->returnTypeConvert($struct);
    }

    /**
     * @param string $pathString
     * @param array  $array
     */
    private function accessDynamically($pathString, &$array)
    {
        $keys = explode('/', substr_replace($pathString, "", -1));
        $ref = &$array;

        foreach ($keys as $key => $value) {
            $ref = &$ref[$value];
        }
        $ref = array();
    }

    /**
     * @param  array|string|\stdClass $struct
     * @param  callable               $callback
     * @return array|string|\stdClass
     */
    public function walker(&$struct, $callback)
    {
        if (!$this->studyType($struct, $problem)) {
            return $problem;
        }

        $this->clockStart();

        $replaceWalker = function (&$struct, $callback) use (&$replaceWalker) {

            if (is_array($struct)) {
                foreach ($struct as $key => &$value) {
                    $callback($struct, $key, $value);

                    if (isset($struct[$key]) && is_array($struct[$key])) {
                        $replaceWalker($value, $callback);
                    }
                }
            }
            return $struct;
        };

        $replacedArray = $replaceWalker($struct, $callback);

        if ($this->config["debug"]) {
            $replacedArray["time"] = $this->clockMark();
        }

        return $this->returnTypeConvert($replacedArray);
    }

    /**
     * @param  array|string|\stdClass $struct1
     * @param  array|string|\stdClass $struct2
     * @param  bool                   $slashtoobject
     * @return array|string|\stdClass
     */
    public function getdiff($struct1, $struct2, $slashtoobject = false)
    {
        $objectPaths1 = $this->collectObjectPaths($struct1);
        $objectPaths2 = $this->collectObjectPaths($struct2);

        if (!$this->studyType($struct1, $problem) || !$this->studyType($struct2, $problem)) {
            return $problem;
        }

        $this->clockStart();

        $structPath1Array = array();
        $structPath2Array = array();

        $this->structPathArray($struct1, $structPath1Array, "");
        $this->structPathArray($struct2, $structPath2Array, "");

        if ($this->config["returntype"] === "array") {
            $deltaDiffArray = $this->structPathArrayDiff($structPath1Array, $structPath2Array, $slashtoobject);
        } else {
            $deltaDiffArray = $this->structPathArrayDiff($structPath1Array, $structPath2Array, false);
            $deltaDiffArray = $this->diffSectionsToObjects(
                $deltaDiffArray,
                $objectPaths1,
                $objectPaths2,
                $slashtoobject
            );
        }

        if ($this->config["debug"]) {
            $deltaDiffArray["time"] = $this->clockMark();
        }

        return $this->returnTypeConvert($deltaDiffArray);
    }

    /**
     * @param array  $assocArray
     * @param array  &$array
     * @param string $currentPath
     */
    private function structPathArray($assocArray, &$array, $currentPath)
    {
        if (is_array($assocArray)) {
            foreach ($assocArray as $key => $value) {
                if (array_key_exists($key, $assocArray)) {
                    $path = $currentPath !== '' ? $currentPath . "/" . $key : sprintf($key);

                    if (gettype($assocArray[$key]) == "array" && !empty($assocArray[$key])) {
                        $this->structPathArray($assocArray[$key], $array, $path);
                    } elseif (gettype($assocArray[$key]) == "object") {
                        if (!empty((array)$assocArray[$key])) {
                            $this->structPathArray((array)$assocArray[$key], $array, $path);
                        } else {
                            $array[$path] = array();
                        }
                    } else {
                        if ($path != "") {
                            $array[$path] = $value;
                        }
                    }
                }
            }
        }
    }

    /**
     * @param  array|string|\stdClass $struct1
     * @param  array|string|\stdClass $struct2
     * @param  bool                   $slashtoobject
     * @return array|string|\stdClass
     */
    public function structMerge($struct1, $struct2, $slashtoobject = false)
    {
        $objectPaths1 = $this->collectObjectPaths($struct1);
        $objectPaths2 = $this->collectObjectPaths($struct2);

        if (!$this->studyType($struct1, $problem) || !$this->studyType($struct2, $problem)) {
            return $problem;
        }

        $this->clockStart();

        $structPath1Array = array();
        $structPath2Array = array();

        $this->structPathArray($struct1, $structPath1Array, "");
        $this->structPathArray($struct2, $structPath2Array, "");
        // A value in struct1 replaces struct2's whole subtree at that path (and vice versa),
        // so a key never ends up both as a leaf and as a container.
        $structPath2Array = $this->dropShadowedPaths($structPath2Array, $structPath1Array);
        // array_replace (not array_merge): PHP casts integer-like path keys such as "1"
        // to int, and array_merge would renumber them instead of letting struct1 win.
        $mergedArray = array_replace($structPath2Array, $structPath1Array);

        if ($this->config["debug"]) {
            $mergedArray["time"] = $this->clockMark();
        }

        if ($slashtoobject) {
            $mergedArray = $this->pathSlashToStruct($mergedArray);
            // Dropping a shadowed list element moves it after its siblings; put lists back in index order.
            $mergedArray = $this->restoreListOrder($mergedArray, $objectPaths1 + $objectPaths2, "");
        }

        if ($this->config["returntype"] !== "array") {
            // struct1's container kinds win over struct2's at the same path.
            $mergedArray = $this->restoreObjects($mergedArray, $objectPaths1 + $objectPaths2, "", !$slashtoobject);
        }

        return $this->returnTypeConvert($mergedArray);
    }

    /**
     * Removes paths that conflict with a winning path: the same key cannot be a leaf in
     * one structure and a container in the other, so the winner's shape is kept.
     *
     * @param  array $paths
     * @param  array $winningPaths
     * @return array
     */
    private function dropShadowedPaths($paths, $winningPaths)
    {
        $winningContainers = array();

        foreach (array_keys($winningPaths) as $winningPath) {
            $prefix = null;
            $segments = explode("/", (string)$winningPath);
            array_pop($segments);

            foreach ($segments as $segment) {
                $prefix = $prefix === null ? $segment : $prefix . "/" . $segment;
                $winningContainers[$prefix] = true;
            }
        }

        foreach (array_keys($paths) as $path) {
            if (array_key_exists($path, $winningPaths)) {
                continue;
            }

            if (isset($winningContainers[$path])) {
                unset($paths[$path]);
                continue;
            }

            $prefix = null;
            $segments = explode("/", (string)$path);
            array_pop($segments);

            foreach ($segments as $segment) {
                $prefix = $prefix === null ? $segment : $prefix . "/" . $segment;

                if (array_key_exists($prefix, $winningPaths)) {
                    unset($paths[$path]);
                    break;
                }
            }
        }

        return $paths;
    }

    /**
     * Records, for each slash path of the input, whether the container there is a JSON
     * object (true) or a list (false). Decoding to associative arrays loses that
     * difference, e.g. {"0":"a"} and ["a"] both become array(0 => "a").
     *
     * @param  mixed  $struct
     * @param  string $path
     * @return array
     */
    private function collectObjectPaths($struct, $path = "")
    {
        if ($path === "" && $this->isJsonString($struct)) {
            $struct = json_decode($struct, false);
        }

        if (is_object($struct)) {
            $children = get_object_vars($struct);
            $paths = array($path => true);
        } elseif (is_array($struct)) {
            $children = $struct;
            $paths = array($path => !array_is_list($struct));
        } else {
            return array();
        }

        foreach ($children as $key => $value) {
            $paths += $this->collectObjectPaths($value, $path === "" ? (string)$key : $path . "/" . $key);
        }

        return $paths;
    }

    /**
     * Turns arrays that were objects in the input into \stdClass, so json_encode keeps
     * them as objects even when their keys are 0..n-1.
     *
     * @param  mixed  $value
     * @param  array  $objectPaths
     * @param  string $path
     * @param  bool   $forceObject
     * @return mixed
     */
    private function restoreObjects($value, $objectPaths, $path, $forceObject = false)
    {
        if (!is_array($value)) {
            return $value;
        }

        $result = array();

        foreach ($value as $key => $child) {
            $childPath = $path === "" ? (string)$key : $path . "/" . $key;
            $result[$key] = $this->restoreObjects($child, $objectPaths, $childPath);
        }

        return $forceObject || !empty($objectPaths[$path]) ? (object)$result : $result;
    }

    /**
     * Sorts containers that were lists in the input back into index order.
     *
     * @param  mixed  $value
     * @param  array  $objectPaths
     * @param  string $path
     * @return mixed
     */
    private function restoreListOrder($value, $objectPaths, $path)
    {
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $child) {
            $childPath = $path === "" ? (string)$key : $path . "/" . $key;
            $value[$key] = $this->restoreListOrder($child, $objectPaths, $childPath);
        }

        $isList = array_key_exists($path, $objectPaths) && $objectPaths[$path] === false;

        if ($isList && count(array_filter(array_keys($value), 'is_int')) === count($value)) {
            ksort($value);
        }

        return $value;
    }

    /**
     * Converts getdiff's flat sections for the "jsonstring" / "object" return types.
     * Changed values keep the container kind of the side they come from (new and
     * newvalue: struct1, removed and oldvalue: struct2). The sections themselves, and
     * every level of their nested form, are objects keyed by path segment.
     *
     * @param  array $deltaDiffArray
     * @param  array $objectPaths1
     * @param  array $objectPaths2
     * @param  bool  $slashtoobject
     * @return array
     */
    private function diffSectionsToObjects($deltaDiffArray, $objectPaths1, $objectPaths2, $slashtoobject)
    {
        $sideObjectPaths = array("new" => $objectPaths1, "removed" => $objectPaths2);

        foreach ($deltaDiffArray as $section => $entries) {
            $leaves = array();

            foreach ($entries as $path => $value) {
                if ($section === "edited") {
                    $leaves[$path] = (object)array(
                        "oldvalue" => $this->restoreObjects($value["oldvalue"], $objectPaths2, (string)$path),
                        "newvalue" => $this->restoreObjects($value["newvalue"], $objectPaths1, (string)$path),
                    );
                } else {
                    $leaves[$path] = $this->restoreObjects($value, $sideObjectPaths[$section], (string)$path);
                }
            }

            $deltaDiffArray[$section] = $slashtoobject ? $this->nestPathsAsObjects($leaves) : (object)$leaves;
        }

        return $deltaDiffArray;
    }

    /**
     * Re-nests slash paths into a tree whose every level is an object; leaf values are
     * kept as they are.
     *
     * @param  array $leaves
     * @return \stdClass
     */
    private function nestPathsAsObjects($leaves)
    {
        $tree = array();

        foreach ($leaves as $path => $value) {
            $node = &$tree;

            foreach (explode("/", (string)$path) as $segment) {
                if (!isset($node[$segment]) || !is_array($node[$segment])) {
                    $node[$segment] = array();
                }

                $node = &$node[$segment];
            }

            $node = $value;
            unset($node);
        }

        $toObjects = function ($node, $path) use (&$toObjects, $leaves) {
            if ($path !== "" && array_key_exists($path, $leaves)) {
                return $node;
            }

            $result = array();

            foreach ($node as $key => $child) {
                $result[$key] = $toObjects($child, $path === "" ? (string)$key : $path . "/" . $key);
            }

            return (object)$result;
        };

        return $toObjects($tree, "");
    }

    /**
     * @param  array $assocArray
     * @return array
     */
    private function pathSlashToStruct($assocArray)
    {
        $newAssocArray = [];

        $this->switchType();

        if (is_array($assocArray)) {
            foreach ($assocArray as $key => $value) {
                if (strpos($key, '/') !== false) {
                    $aux = explode("/", $key);
                    $newKey = $aux[0];
                    array_shift($aux);

                    if (isset($newAssocArray[$newKey])) {
                        $newAssocArray[$newKey] = $this->createDynamicallyObjects($newAssocArray[$newKey], $aux);
                        $newAssocArray[$newKey] = $this->setDynamicallyValue($newAssocArray[$newKey], $aux, $value);
                    } else {
                        $newAssocArray[$newKey] = $this->createDynamicallyObjects(array(), $aux);
                        $newAssocArray[$newKey] = $this->setDynamicallyValue($newAssocArray[$newKey], $aux, $value);
                    }
                } else {
                    $newAssocArray[$key] = $value;
                }
            }
        }

        $this->switchType();

        return $newAssocArray;
    }

    /**
     * @param  array $structPath1Array
     * @param  array $structPath2Array
     * @param  bool  $slashtoobject
     * @return array
     */
    private function structPathArrayDiff($structPath1Array, $structPath2Array, $slashtoobject)
    {
        $deltaDiffArray = array(
            "new"     => array(),
            "removed" => array(),
            "edited"  => array()
        );

        foreach ($structPath1Array as $key1 => $value1) {
            if (array_key_exists($key1, $structPath2Array)) {
                if ($value1 !== $structPath2Array[$key1]) {
                    $edited = array(
                        "oldvalue" => $structPath2Array[$key1],
                        "newvalue" => $value1
                    );
                    $deltaDiffArray["edited"][$key1] = $edited;
                }
            } else {
                $deltaDiffArray["new"][$key1] = $value1;
            }
        }

        $removido = array_diff_key($structPath2Array, $structPath1Array);

        if (!empty($removido)) {
            foreach ($removido as $key => $value) {
                $deltaDiffArray["removed"][$key] = $value;
            }
        }

        if ($slashtoobject) {
            foreach ($deltaDiffArray as $key => &$value) {
                $value = $this->pathSlashToStruct($value);
            }
        }

        return $deltaDiffArray;
    }

    /**
     * @param  array|string|\stdClass $struct
     * @return array|string|\stdClass
     */
    private function returnTypeConvert($struct)
    {
        switch ($this->config["returntype"]) {
            case 'jsonstring':
                if (!($this->isJsonString($struct))) {
                    return json_encode($struct);
                }
                return $struct;
                break;
            case 'object':
                return json_decode(json_encode($struct), false);
                break;
            case 'array':
                return $struct;
                break;
            default:
                return "returntype is not valid!";
                break;
        }
    }

    /**
     * @param  array|string|\stdClass &$struct
     * @param  string                 &$problem
     * @return bool
     */
    private function studyType(&$struct, &$problem)
    {
        if ($this->isJsonString($struct)) {
            $struct = json_decode($struct, true);
            return true;
        } elseif (is_array($struct)) {
            return true;
        } elseif (is_object($struct)) {
            $struct = (array)$struct;
            return true;
        } else {
            $problem = "the parameter is not a valid structure";
            return false;
        }
    }

    /**
     * @param  mixed $string
     * @return bool
     */
    private function isJsonString($string)
    {
        if (!is_string($string)) {
            return false;
        }

        json_decode($string);

        return json_last_error() === JSON_ERROR_NONE;
    }

    private function clockStart()
    {
        $this->timeStart = round(microtime(true) * 1000);
    }

    /**
     * @return string
     */
    private function clockMark()
    {
        return round(microtime(true) * 1000) - $this->timeStart . " milliseconds";
    }

    private function switchType()
    {
        $aux = $this->config["returntype"];
        $this->config["returntype"] = $this->typeToWork;
        $this->typeToWork = $aux;
    }
}
