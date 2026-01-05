import { HttpInterceptorFn } from '@angular/common/http';
import { XSSProtectionUtil } from '../utils/xss-protection.util';

/**
 * XSS Protection Interceptor
 * 
 * Interceptor لحماية XSS في HTTP responses
 * 
 * يحمي من XSS عبر:
 * 1. إضافة security headers للـ requests
 * 2. تنظيف البيانات المستقبلة من API (يمكن تطبيقها في error interceptor)
 * 
 * ملاحظة: تنظيف البيانات يجب أن يتم في Components بعد استلامها
 * لأن تنظيف Responses في Interceptor قد يؤثر على بنية البيانات
 */
export const xssInterceptor: HttpInterceptorFn = (req, next) => {
  // Clone the request (requests are immutable)
  const clonedRequest = req.clone({
    setHeaders: {
      // Add security headers to requests
      'X-Requested-With': 'XMLHttpRequest',
    }
  });

  // Process the request
  return next(clonedRequest);
};

/**
 * Sanitize API response data
 * تنظيف بيانات API response
 * 
 * يمكن استخدام هذه الدالة في Components بعد استلام البيانات
 */
export function sanitizeApiResponse(data: any): any {
  if (!data) {
    return data;
  }

  // If it's a string, escape HTML
  if (typeof data === 'string') {
    return XSSProtectionUtil.escapeHtml(data);
  }

  // If it's an array, sanitize each item
  if (Array.isArray(data)) {
    return data.map(item => sanitizeApiResponse(item));
  }

  // If it's an object, sanitize each property
  if (typeof data === 'object') {
    const sanitized: any = {};
    for (const key in data) {
      if (data.hasOwnProperty(key)) {
        sanitized[key] = sanitizeApiResponse(data[key]);
      }
    }
    return sanitized;
  }

  // Return primitives as-is
  return data;
}

