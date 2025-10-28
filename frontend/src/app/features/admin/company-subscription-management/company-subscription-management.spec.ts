import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CompanySubscriptionManagement } from './company-subscription-management';

describe('CompanySubscriptionManagement', () => {
  let component: CompanySubscriptionManagement;
  let fixture: ComponentFixture<CompanySubscriptionManagement>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [CompanySubscriptionManagement]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CompanySubscriptionManagement);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
