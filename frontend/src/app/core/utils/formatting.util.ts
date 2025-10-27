/**
 * Utility functions for formatting data to human-readable formats
 */
export class FormattingUtil {
  
  /**
   * Converts snake_case industry values to Title Case
   * Example: 'information_technology' -> 'Information Technology'
   */
  static formatIndustry(industry: string | undefined): string {
    if (!industry) return 'Not specified';
    
    // Convert snake_case to Title Case
    return industry
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
      .join(' ');
  }

  /**
   * Formats company size labels
   */
  static formatCompanySize(size: string | undefined): string {
    if (!size) return 'Unknown';
    
    const labels: Record<string, string> = {
      'startup': 'Startup (1-10 employees)',
      'small': 'Small (11-50 employees)',
      'medium': 'Medium (51-200 employees)',
      'large': 'Large (201-1000 employees)',
      'enterprise': 'Enterprise (1000+ employees)'
    };
    
    return labels[size] || 'Unknown';
  }

  /**
   * Formats job type labels
   */
  static formatJobType(type: string | undefined): string {
    if (!type) return 'Not specified';
    
    const formatted: Record<string, string> = {
      'full_time': 'Full Time',
      'part_time': 'Part Time',
      'contract': 'Contract',
      'freelance': 'Freelance',
      'internship': 'Internship'
    };
    
    return formatted[type] || type;
  }

  /**
   * Formats salary range
   */
  static formatSalary(min?: number, max?: number): string {
    if (!min && !max) return 'Salary not specified';
    if (min && max) return `$${this.formatNumber(min)} - $${this.formatNumber(max)}`;
    if (min) return `From $${this.formatNumber(min)}`;
    return `Up to $${this.formatNumber(max!)}`;
  }

  /**
   * Formats numbers with commas
   */
  private static formatNumber(num: number): string {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }
}
