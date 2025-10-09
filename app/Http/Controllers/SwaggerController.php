<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     title="Amaniya Job Platform API",
 *     version="1.0.0",
 *     description="RESTful API for the Amaniya job platform - connecting workers with companies",
 *     @OA\Contact(
 *         email="support@amaniya.com",
 *         name="Amaniya Support"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 * 
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="API Server"
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter your Bearer token in the format: Bearer {token}"
 * )
 * 
 * @OA\Tag(
 *     name="Authentication",
 *     description="User authentication endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Jobs",
 *     description="Job management endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Companies",
 *     description="Company management endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Worker Profiles",
 *     description="Worker profile management endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Applications",
 *     description="Job application management endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Notifications",
 *     description="Notification management endpoints"
 * )
 * 
 * @OA\Tag(
 *     name="Permissions",
 *     description="Role and permission management endpoints"
 * )
 * 
 * @OA\ExternalDocumentation(
 *     description="Find out more about Amaniya",
 *     url="https://amaniya.com"
 * )
 */
class SwaggerController extends Controller
{
    // This controller is only used for Swagger documentation generation
}
