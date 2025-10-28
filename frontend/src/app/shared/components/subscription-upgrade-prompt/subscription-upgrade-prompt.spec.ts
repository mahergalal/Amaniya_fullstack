import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SubscriptionUpgradePrompt } from './subscription-upgrade-prompt';

describe('SubscriptionUpgradePrompt', () => {
  let component: SubscriptionUpgradePrompt;
  let fixture: ComponentFixture<SubscriptionUpgradePrompt>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SubscriptionUpgradePrompt]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SubscriptionUpgradePrompt);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
