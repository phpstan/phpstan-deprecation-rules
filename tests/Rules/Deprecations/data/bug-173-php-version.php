<?php

namespace HttpResponseHeader173PhpVersion;

function readWithVersionGuards(): void
{
	if (PHP_VERSION_ID >= 80500) {
		echo $http_response_header[0];
	}

	if (PHP_VERSION_ID < 80500) {
		echo $http_response_header[0];
	}

	echo $http_response_header[0];
}
