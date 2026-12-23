<?php

namespace Zack\PhpDsAlgo\Constants;

class ErrorMessages
{
    const LINKEDLIST_IS_EMPTY = "Linkedlist is empty";
    const INDEX_OUT_OF_BOUND = "Index out of bounds";
    const NO_NODE_WITH_THIS_VALUE = "No node with this value";
    const LINKEDLIST_VALUES_NOT_A_LIST = "Expected a list with sequential numeric keys.";
    const LINKEDLIST_INVALID_NODE = "All elements must be instances of %s";
    const LINKEDLIST_CHANGED_DURING_ITERATION = "The list was structurally modified during iteration.";
    const RLE_ODD_LENGTH = "Invalid encoded string: the input length must be even.";
    const RLE_NON_NUMERIC_COUNT = "Invalid encoded string: expected a numeric repetition count at position %d.";
    const RLE_INVALID_CHARACTERS = "Invalid encoded string: invalid characters.";
    const HASHING_SEARCH_NOT_A_LIST = "Hashing search only supports sequential, zero-based indexed arrays.";
}
