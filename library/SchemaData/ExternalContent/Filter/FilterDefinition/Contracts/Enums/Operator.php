<?php

namespace Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\Enums;

enum Operator
{
    case EQUALS;
    case NOT_EQUALS;
    case CONTAINS;
    case NOT_CONTAINS;
}
