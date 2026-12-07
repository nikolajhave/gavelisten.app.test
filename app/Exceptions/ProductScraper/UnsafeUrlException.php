<?php

namespace App\Exceptions\ProductScraper;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class UnsafeUrlException extends Exception implements ShouldntReport {}
