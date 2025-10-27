export enum JobCategory {
  TOP_MANAGEMENT = 'top_management',
  ACCOUNTS_TAX = 'accounts_tax',
  BANKING_FINANCIAL = 'banking_financial',
  CONSTRUCTION = 'construction',
  HR_INDUSTRIAL = 'hr_industrial',
  IT_SOFTWARE = 'it_software',
  SALES_BUSINESS = 'sales_business',
  MARKETING = 'marketing',
  HEALTHCARE = 'healthcare',
  EDUCATION = 'education',
  ENGINEERING = 'engineering',
  CUSTOMER_SERVICE = 'customer_service'
}

export const JobCategoryLabels: Record<JobCategory, string> = {
  [JobCategory.TOP_MANAGEMENT]: 'Top Management',
  [JobCategory.ACCOUNTS_TAX]: 'Accounts / Tax',
  [JobCategory.BANKING_FINANCIAL]: 'Banking / Financial Services',
  [JobCategory.CONSTRUCTION]: 'Construction',
  [JobCategory.HR_INDUSTRIAL]: 'HR / Industrial Relations',
  [JobCategory.IT_SOFTWARE]: 'IT / Software',
  [JobCategory.SALES_BUSINESS]: 'Sales / Business Development',
  [JobCategory.MARKETING]: 'Marketing',
  [JobCategory.HEALTHCARE]: 'Healthcare',
  [JobCategory.EDUCATION]: 'Education',
  [JobCategory.ENGINEERING]: 'Engineering',
  [JobCategory.CUSTOMER_SERVICE]: 'Customer Service'
};

export const JobCategoryOptions = Object.values(JobCategory).map(category => ({
  label: JobCategoryLabels[category],
  value: category
}));

export const PopularJobCategories = [
  JobCategory.IT_SOFTWARE,
  JobCategory.SALES_BUSINESS,
  JobCategory.MARKETING,
  JobCategory.HEALTHCARE,
  JobCategory.EDUCATION,
  JobCategory.ENGINEERING,
  JobCategory.CUSTOMER_SERVICE,
  JobCategory.ACCOUNTS_TAX
];
