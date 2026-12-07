<?php

namespace App\Exceptions\ProductScraper;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class ProductScrapeException extends Exception implements ShouldntReport {}
