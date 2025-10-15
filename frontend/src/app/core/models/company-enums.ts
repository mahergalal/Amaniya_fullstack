/**
 * Company Type Enum
 */
export enum CompanyType {
  CORPORATE = 'corporate',
  STARTUP = 'startup',
  SME = 'sme',
  ENTERPRISE = 'enterprise',
  NON_PROFIT = 'non_profit',
  GOVERNMENT = 'government',
  EDUCATIONAL = 'educational'
}

/**
 * Company Type Options for Dropdowns
 */
export const COMPANY_TYPE_OPTIONS = [
  { value: CompanyType.CORPORATE, label: 'Corporate' },
  { value: CompanyType.STARTUP, label: 'Startup' },
  { value: CompanyType.SME, label: 'Small & Medium Enterprise' },
  { value: CompanyType.ENTERPRISE, label: 'Enterprise' },
  { value: CompanyType.NON_PROFIT, label: 'Non-Profit' },
  { value: CompanyType.GOVERNMENT, label: 'Government' },
  { value: CompanyType.EDUCATIONAL, label: 'Educational Institution' }
];

/**
 * Country Options for Dropdowns
 * Focus on Middle East, Gulf, and major international countries
 */
export const COUNTRY_OPTIONS = [
  // Middle East & Gulf Countries
  { value: 'saudi_arabia', label: 'Saudi Arabia', region: 'Middle East' },
  { value: 'uae', label: 'United Arab Emirates', region: 'Middle East' },
  { value: 'qatar', label: 'Qatar', region: 'Middle East' },
  { value: 'kuwait', label: 'Kuwait', region: 'Middle East' },
  { value: 'bahrain', label: 'Bahrain', region: 'Middle East' },
  { value: 'oman', label: 'Oman', region: 'Middle East' },
  { value: 'yemen', label: 'Yemen', region: 'Middle East' },
  { value: 'lebanon', label: 'Lebanon', region: 'Middle East' },
  { value: 'jordan', label: 'Jordan', region: 'Middle East' },
  { value: 'syria', label: 'Syria', region: 'Middle East' },
  { value: 'iraq', label: 'Iraq', region: 'Middle East' },
  { value: 'iran', label: 'Iran', region: 'Middle East' },
  { value: 'turkey', label: 'Turkey', region: 'Middle East' },
  { value: 'israel', label: 'Israel', region: 'Middle East' },
  { value: 'palestine', label: 'Palestine', region: 'Middle East' },

  // North Africa
  { value: 'egypt', label: 'Egypt', region: 'Africa' },
  { value: 'libya', label: 'Libya', region: 'Africa' },
  { value: 'tunisia', label: 'Tunisia', region: 'Africa' },
  { value: 'algeria', label: 'Algeria', region: 'Africa' },
  { value: 'morocco', label: 'Morocco', region: 'Africa' },
  { value: 'sudan', label: 'Sudan', region: 'Africa' },

  // South Asia
  { value: 'india', label: 'India', region: 'Asia' },
  { value: 'pakistan', label: 'Pakistan', region: 'Asia' },
  { value: 'bangladesh', label: 'Bangladesh', region: 'Asia' },
  { value: 'sri_lanka', label: 'Sri Lanka', region: 'Asia' },
  { value: 'afghanistan', label: 'Afghanistan', region: 'Asia' },

  // Southeast Asia
  { value: 'thailand', label: 'Thailand', region: 'Asia' },
  { value: 'vietnam', label: 'Vietnam', region: 'Asia' },
  { value: 'indonesia', label: 'Indonesia', region: 'Asia' },
  { value: 'malaysia', label: 'Malaysia', region: 'Asia' },
  { value: 'singapore', label: 'Singapore', region: 'Asia' },
  { value: 'philippines', label: 'Philippines', region: 'Asia' },

  // East Asia
  { value: 'china', label: 'China', region: 'Asia' },
  { value: 'japan', label: 'Japan', region: 'Asia' },
  { value: 'south_korea', label: 'South Korea', region: 'Asia' },
  { value: 'hong_kong', label: 'Hong Kong', region: 'Asia' },

  // Europe - Major Countries
  { value: 'united_kingdom', label: 'United Kingdom', region: 'Europe' },
  { value: 'ireland', label: 'Ireland', region: 'Europe' },
  { value: 'france', label: 'France', region: 'Europe' },
  { value: 'germany', label: 'Germany', region: 'Europe' },
  { value: 'italy', label: 'Italy', region: 'Europe' },
  { value: 'spain', label: 'Spain', region: 'Europe' },
  { value: 'portugal', label: 'Portugal', region: 'Europe' },
  { value: 'netherlands', label: 'Netherlands', region: 'Europe' },
  { value: 'belgium', label: 'Belgium', region: 'Europe' },
  { value: 'switzerland', label: 'Switzerland', region: 'Europe' },
  { value: 'austria', label: 'Austria', region: 'Europe' },
  { value: 'norway', label: 'Norway', region: 'Europe' },
  { value: 'sweden', label: 'Sweden', region: 'Europe' },
  { value: 'denmark', label: 'Denmark', region: 'Europe' },
  { value: 'finland', label: 'Finland', region: 'Europe' },
  { value: 'russia', label: 'Russia', region: 'Europe' },
  { value: 'poland', label: 'Poland', region: 'Europe' },
  { value: 'greece', label: 'Greece', region: 'Europe' },

  // North America
  { value: 'united_states', label: 'United States', region: 'North America' },
  { value: 'canada', label: 'Canada', region: 'North America' },
  { value: 'mexico', label: 'Mexico', region: 'North America' },

  // South America
  { value: 'brazil', label: 'Brazil', region: 'South America' },
  { value: 'argentina', label: 'Argentina', region: 'South America' },
  { value: 'chile', label: 'Chile', region: 'South America' },
  { value: 'colombia', label: 'Colombia', region: 'South America' },

  // Sub-Saharan Africa
  { value: 'south_africa', label: 'South Africa', region: 'Africa' },
  { value: 'nigeria', label: 'Nigeria', region: 'Africa' },
  { value: 'kenya', label: 'Kenya', region: 'Africa' },
  { value: 'ethiopia', label: 'Ethiopia', region: 'Africa' },

  // Oceania
  { value: 'australia', label: 'Australia', region: 'Oceania' },
  { value: 'new_zealand', label: 'New Zealand', region: 'Oceania' }
];

/**
 * Get country label by value
 */
export function getCountryLabel(value: string): string {
  const country = COUNTRY_OPTIONS.find(c => c.value === value);
  return country ? country.label : value;
}

/**
 * Get company type label by value
 */
export function getCompanyTypeLabel(value: string): string {
  const type = COMPANY_TYPE_OPTIONS.find(t => t.value === value);
  return type ? type.label : value;
}

/**
 * Get countries grouped by region
 */
export function getCountriesGroupedByRegion() {
  const grouped: { [key: string]: typeof COUNTRY_OPTIONS } = {};
  
  COUNTRY_OPTIONS.forEach(country => {
    if (!grouped[country.region]) {
      grouped[country.region] = [];
    }
    grouped[country.region].push(country);
  });
  
  return grouped;
}

