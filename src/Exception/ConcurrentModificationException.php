<?php

namespace Zack\PhpDsAlgo\Exception;

use RuntimeException;

/**
 * Thrown when a linked list is changed while it is being iterated (by foreach,
 * or inside a map()/filter()/reduce() callback). The change itself is kept;
 * the iteration stops.
 */
class ConcurrentModificationException extends RuntimeException {}
