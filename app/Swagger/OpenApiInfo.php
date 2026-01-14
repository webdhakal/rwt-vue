<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Medisafe Frontend API Documentation",
 *     version="1.0.0",
 *     description="API documentation for Medisafe Frontend API - provides product data with filtering, sorting, and categorization capabilities"
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="API server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="JWT Authorization header using the Bearer scheme. Example: 'Authorization: Bearer {token}'"
 * )
 *
 * @OA\Tag(
 *     name="Products",
 *     description="Product management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Categories",
 *     description="Product category management endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Cart",
 *     description="Shopping cart management endpoints - supports both guest and authenticated users"
 * )
 *
 * @OA\Tag(
 *     name="System",
 *     description="System and health check endpoints"
 * )
 *
 * @OA\Parameter(
 *     parameter="AcceptHeader",
 *     name="Accept",
 *     in="header",
 *     required=false,
 *     description="Accept header, default is application/json",
 *     @OA\Schema(type="string", default="application/json")
 * )
 */
class OpenApiInfo {}
