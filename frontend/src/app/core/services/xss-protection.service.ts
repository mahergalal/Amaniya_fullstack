import { Injectable, inject } from '@angular/core';
import { DomSanitizer, SafeHtml, SafeUrl, SafeStyle, SafeResourceUrl } from '@angular/platform-browser';
import { XSSProtectionUtil } from '../utils/xss-protection.util';

/**
 * XSS Protection Service
 * 
 * خدمة حماية XSS الشاملة
 * 
 * الحماية الحقيقية تكون عبر:
 * 1. Output Escaping حسب السياق
 * 2. Content Security Policy (CSP)
 * 3. عدم الثقة بأي بيانات مصدرها المستخدم
 * 
 * كثير من الاختراقات الكبرى حدثت بسبب الاستهانة بـ XSS،
 * خصوصًا عبر الروابط والملفات وDOM-based XSS.
 */
@Injectable({
  providedIn: 'root'
})
export class XSSProtectionService {
  private sanitizer = inject(DomSanitizer);

  /**
   * Sanitize HTML content (for innerHTML)
   * تنظيف محتوى HTML
   */
  sanitizeHtml(content: string | null | undefined): SafeHtml {
    return XSSProtectionUtil.sanitizeHtml(this.sanitizer, content);
  }

  /**
   * Sanitize URL (for href, src attributes)
   * تنظيف الروابط
   */
  sanitizeUrl(url: string | null | undefined): SafeUrl {
    return XSSProtectionUtil.sanitizeUrl(this.sanitizer, url);
  }

  /**
   * Sanitize Resource URL (for iframe src, object data)
   * تنظيف روابط الموارد
   */
  sanitizeResourceUrl(url: string | null | undefined): SafeResourceUrl {
    return XSSProtectionUtil.sanitizeResourceUrl(this.sanitizer, url);
  }

  /**
   * Sanitize Style (for style attribute)
   * تنظيف الأنماط
   */
  sanitizeStyle(style: string | null | undefined): SafeStyle {
    return XSSProtectionUtil.sanitizeStyle(this.sanitizer, style);
  }

  /**
   * Sanitize file URL (strict validation)
   * تنظيف روابط الملفات
   */
  sanitizeFileUrl(url: string | null | undefined): SafeResourceUrl {
    return XSSProtectionUtil.sanitizeFileUrl(this.sanitizer, url);
  }

  /**
   * Escape HTML entities (for text content)
   * تهريب HTML entities للمحتوى النصي
   */
  escapeHtml(text: string | null | undefined): string {
    return XSSProtectionUtil.escapeHtml(text);
  }

  /**
   * Escape URL parameters
   * تهريب معاملات URL
   */
  escapeUrlParam(param: string | null | undefined): string {
    return XSSProtectionUtil.escapeUrlParam(param);
  }

  /**
   * Sanitize user input for display (text content only)
   * تنظيف بيانات المستخدم للعرض
   */
  sanitizeUserInput(input: string | null | undefined): string {
    return XSSProtectionUtil.sanitizeUserInput(input);
  }

  /**
   * Validate URL format
   * التحقق من صيغة URL
   */
  isValidUrl(url: string | null | undefined): boolean {
    return XSSProtectionUtil.isValidUrl(url);
  }

  /**
   * Strip HTML tags (convert HTML to plain text)
   * إزالة HTML tags
   */
  stripHtml(html: string | null | undefined): string {
    return XSSProtectionUtil.stripHtml(html);
  }

  /**
   * Sanitize multiple values (for arrays)
   * تنظيف قيم متعددة
   */
  sanitizeUrls(urls: (string | null | undefined)[]): SafeUrl[] {
    return urls.map(url => this.sanitizeUrl(url));
  }
}

