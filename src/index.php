<?php

use Zack\PhpDsAlgo\Algorithmes\ArraySortAlgorythmes;
use Zack\PhpDsAlgo\Algorithmes\Strings\JaroSimilarity;
use Zack\PhpDsAlgo\Algorithmes\Strings\SundayAlgorithm;
use Zack\PhpDsAlgo\DataStructure\LinkedList\Single\SingleLinkedList;

require_once "vendor/autoload.php";




$array_big = [2, 34, 1, 2, 7, 6, 1, 9, 22, 75, 222];
$array = [7, 23, 134, 451, 892];
$array_small = [2, 34, 1, 2];

ArraySortAlgorythmes::bucketSort($array);



$data = [
    'A' => [
        ['destination' => 'B', 'weight' => 2],
        ['destination' => 'C', 'weight' => 6],
    ],
    'B' => [
        ['destination' => 'D', 'weight' => 5],
        ['destination' => 'A', 'weight' => 2],
        ['destination' => 'C', 'weight' => 9],
    ],
    'C' => [
        ['destination' => 'A', 'weight' => 6],
        ['destination' => 'D', 'weight' => 8],
        ['destination' => 'B', 'weight' => 9],
    ],
    'D' => [
        ['destination' => 'B', 'weight' => 5],
        ['destination' => 'C', 'weight' => 8],

    ],
];

/* 
$list = SingleLinkedList::of([1, 2, 3]);

foreach ($list as $v) {
    echo $v;
    if ($v === 3) {
        $list->prepend(0);   // change made at the last value
    }
}
 */

$index = SundayAlgorithm::run("ABCDEFGHI", "CDE");
echo $index == -1 ? "nothing found " : "found at : " . $index . PHP_EOL;

/* $graph = new Graph();
$graph->buildFromAdjencyList($data);
$graph->display();
$dj = new DijkstraAlgorithm();
$dj->calculateDistances($graph, "A");

$dj->display();
print_r($dj->findShortestPath("D")); */
/*
print_r( */
/* $heap = new MinHeap([1, 3, 5, 7, 9, 11, 13]);
$heap->insert(2); */
/* print_r($heap->getData()); */



/* $hashTable = new HashTable();

$hashTable->insert('apple');

var_dump($hashTable); */

//KMP::run("hello", "h");