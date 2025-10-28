import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SubscriptionCards } from './subscription-cards';

describe('SubscriptionCards', () => {
  let component: SubscriptionCards;
  let fixture: ComponentFixture<SubscriptionCards>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SubscriptionCards]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SubscriptionCards);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
