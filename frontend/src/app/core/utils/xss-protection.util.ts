import { DomSanitizer, SafeHtml, SafeUrl, SafeStyle, SafeScript, SafeResourceUrl } from '@angular/platform-browser';

/**
 * XSS Protection Utilities
 * 
 * الحماية الحقيقية تكون عبر Output Escaping حسب السياق،
 * واستخدام Content Security Policy (CSP)،
 * وعدم الثقة بأي بيانات مصدرها المستخدم — حتى بعد التحقق منها.
 * 
 * كثير من الاختراقات الكبرى حدثت بسبب الاستهانة بـ XSS،
 * خصوصًا عبر الروابط والملفات وDOM-based XSS.
 */

export class XSSProtectionUtil {
  /**
   * Sanitize HTML content (for innerHTML)
   * تنظيف محتوى HTML
   */
  static sanitizeHtml(sanitizer: DomSanitizer, content: string | null | undefined): SafeHtml {
    if (!content) {
      return sanitizer.sanitize(1, '') as SafeHtml;
    }
    
    // Angular's DomSanitizer automatically escapes dangerous content
    return sanitizer.sanitize(1, content) as SafeHtml;
  }

  /**
   * Sanitize URL (for href, src attributes)
   * تنظيف الروابط
   */
  static sanitizeUrl(sanitizer: DomSanitizer, url: string | null | undefined): SafeUrl {
    if (!url) {
      return sanitizer.sanitize(2, '') as SafeUrl;
    }

    // Validate URL format
    try {
      // Check for javascript: protocol
      if (url.toLowerCase().trim().startsWith('javascript:')) {
        return sanitizer.sanitize(2, '') as SafeUrl;
      }

      // Check for data: protocol - allow only for images
      if (url.toLowerCase().trim().startsWith('data:')) {
        // Allow data URLs for images only
        if (url.toLowerCase().includes('image/')) {
          return sanitizer.sanitize(2, url) as SafeUrl;
        }
        // Block other data URLs
        return sanitizer.sanitize(2, '') as SafeUrl;
      }

      // For http/https URLs, sanitize normally
      return sanitizer.sanitize(2, url) as SafeUrl;
    } catch (error) {
      // Invalid URL, return empty
      return sanitizer.sanitize(2, '') as SafeUrl;
    }
  }

  /**
   * Sanitize Resource URL (for iframe src, object data)
   * تنظيف روابط الموارد
   */
  static sanitizeResourceUrl(sanitizer: DomSanitizer, url: string | null | undefined): SafeResourceUrl {
    if (!url) {
      return sanitizer.sanitize(4, '') as SafeResourceUrl;
    }

    // Only allow http/https URLs for resources
    try {
      const urlLower = url.toLowerCase().trim();
      
      // Block javascript: and data: protocols
      if (urlLower.startsWith('javascript:') || urlLower.startsWith('data:')) {
        return sanitizer.sanitize(4, '') as SafeResourceUrl;
      }

      // Allow only http/https
      if (urlLower.startsWith('http://') || urlLower.startsWith('https://')) {
        return sanitizer.sanitize(4, url) as SafeResourceUrl;
      }

      // Block everything else
      return sanitizer.sanitize(4, '') as SafeResourceUrl;
    } catch (error) {
      return sanitizer.sanitize(4, '') as SafeResourceUrl;
    }
  }

  /**
   * Sanitize Style (for style attribute)
   * تنظيف الأنماط
   */
  static sanitizeStyle(sanitizer: DomSanitizer, style: string | null | undefined): SafeStyle {
    if (!style) {
      return sanitizer.sanitize(3, '') as SafeStyle;
    }
    
    // Angular's DomSanitizer automatically escapes dangerous CSS
    return sanitizer.sanitize(3, style) as SafeStyle;
  }

  /**
   * Sanitize Script (rarely needed - avoid if possible)
   * تنظيف السكريبتات (تجنب استخدامها إن أمكن)
   */
  static sanitizeScript(sanitizer: DomSanitizer, script: string | null | undefined): SafeScript {
    if (!script) {
      return sanitizer.sanitize(5, '') as SafeScript;
    }
    
    // WARNING: Only use for trusted content from your own system
    // لا تستخدم هذا إلا للمحتوى الموثوق من نظامك
    return sanitizer.sanitize(5, script) as SafeScript;
  }

  /**
   * Escape HTML entities (for text content)
   * تهريب HTML entities للمحتوى النصي
   */
  static escapeHtml(text: string | null | undefined): string {
    if (!text) {
      return '';
    }

    const map: { [key: string]: string } = {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;',
      '/': '&#x2F;',
    };

    return text.replace(/[&<>"'\/]/g, (char) => map[char]);
  }

  /**
   * Escape JavaScript string (for inline scripts - avoid if possible)
   * تهريب JavaScript (تجنب استخدامه إن أمكن)
   */
  static escapeJs(text: string | null | undefined): string {
    if (!text) {
      return '';
    }

    return text
      .replace(/\\/g, '\\\\')
      .replace(/'/g, "\\'")
      .replace(/"/g, '\\"')
      .replace(/\n/g, '\\n')
      .replace(/\r/g, '\\r')
      .replace(/\t/g, '\\t')
      .replace(/\f/g, '\\f')
      .replace(/\v/g, '\\v')
      .replace(/\0/g, '\\0')
      .replace(/</g, '\\u003C')
      .replace(/>/g, '\\u003E');
  }

  /**
   * Escape URL parameters
   * تهريب معاملات URL
   */
  static escapeUrlParam(param: string | null | undefined): string {
    if (!param) {
      return '';
    }

    try {
      return encodeURIComponent(param);
    } catch (error) {
      return '';
    }
  }

  /**
   * Validate and sanitize file URL
   * التحقق من وتنظيف روابط الملفات
   */
  static sanitizeFileUrl(sanitizer: DomSanitizer, url: string | null | undefined): SafeResourceUrl {
    if (!url) {
      return sanitizer.sanitize(4, '') as SafeResourceUrl;
    }

    const urlLower = url.toLowerCase().trim();

    // Block dangerous protocols
    if (
      urlLower.startsWith('javascript:') ||
      urlLower.startsWith('vbscript:') ||
      urlLower.startsWith('data:') ||
      urlLower.startsWith('file:')
    ) {
      return sanitizer.sanitize(4, '') as SafeResourceUrl;
    }

    // Only allow http/https
    if (urlLower.startsWith('http://') || urlLower.startsWith('https://')) {
      return sanitizer.sanitize(4, url) as SafeResourceUrl;
    }

    // Allow relative URLs that start with /
    if (url.startsWith('/')) {
      return sanitizer.sanitize(4, url) as SafeResourceUrl;
    }

    return sanitizer.sanitize(4, '') as SafeResourceUrl;
  }

  /**
   * Sanitize user input for display (text content only)
   * تنظيف بيانات المستخدم للعرض (نص فقط)
   */
  static sanitizeUserInput(input: string | null | undefined): string {
    if (!input) {
      return '';
    }

    // Escape HTML entities for safe text display
    return this.escapeHtml(input);
  }

  /**
   * Validate URL format (basic validation)
   * التحقق من صيغة URL
   */
  static isValidUrl(url: string | null | undefined): boolean {
    if (!url) {
      return false;
    }

    try {
      // Block javascript: protocol
      if (url.toLowerCase().trim().startsWith('javascript:')) {
        return false;
      }

      // Try to create URL object (validates format)
      new URL(url);
      return true;
    } catch {
      // Try relative URL
      try {
        new URL(url, 'http://localhost');
        return true;
      } catch {
        return false;
      }
    }
  }

  /**
   * Strip HTML tags (convert HTML to plain text)
   * إزالة HTML tags (تحويل HTML إلى نص عادي)
   * SSR compatible version
   */
  static stripHtml(html: string | null | undefined): string {
    if (!html) {
      return '';
    }

    // SSR compatible: Use regex to remove HTML tags
    // This is safer than using DOM in SSR context
    return html
      .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '') // Remove script tags
      .replace(/<style\b[^<]*(?:(?!<\/style>)<[^<]*)*<\/style>/gi, '') // Remove style tags
      .replace(/<[^>]+>/g, '') // Remove all HTML tags
      .replace(/&nbsp;/g, ' ') // Replace &nbsp; with space
      .replace(/&amp;/g, '&') // Replace &amp; with &
      .replace(/&lt;/g, '<') // Replace &lt; with <
      .replace(/&gt;/g, '>') // Replace &gt; with >
      .replace(/&quot;/g, '"') // Replace &quot; with "
      .replace(/&#039;/g, "'") // Replace &#039; with '
      .trim();
  }
}

