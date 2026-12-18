import { ConflictException, Injectable, NotFoundException, UnauthorizedException, UnprocessableEntityException } from '@nestjs/common';
import { createHash, randomBytes } from 'node:crypto';
import { compare, hash } from 'bcryptjs';
import { PrismaService } from './prisma/prisma.service.js';
import { CategoryDto, ExpenseDto, ExpensePatchDto, LoginDto, ProductDto, ProductPatchDto, RegisterDto, SaleDto, StockAdjustmentDto } from './api.dto.js';
import { PaymentMethod, Prisma } from './generated/prisma/client.js';

type Owner = { id: bigint; name: string; email: string };
const idOf = (id: number | string | bigint) => BigInt(id);
const cents = (value: Prisma.Decimal | string | number) => {
  const raw = String(value); const negative = raw.startsWith('-');
  const [whole, fraction = ''] = (negative ? raw.slice(1) : raw).split('.');
  const amount = Number(whole) * 100 + Number((fraction + '00').slice(0, 2));
  return negative ? -amount : amount;
};
const money = (value: number) => (value / 100).toFixed(2);
const publicUser = (u: Owner) => ({ id: Number(u.id), name: u.name, email: u.email });
const categoryView = (c: any) => ({ id: Number(c.id), name: c.name, description: c.description, created_at: c.createdAt, product_count: c._count?.products ?? 0 });
const productView = (p: any) => ({ id: Number(p.id), name: p.name, sku: p.sku, description: p.description, cost_price: p.costPrice.toFixed(2), selling_price: p.sellingPrice.toFixed(2), quantity: p.quantity, low_stock_threshold: p.lowStockThreshold, is_active: p.isActive, created_at: p.createdAt, updated_at: p.updatedAt, category_id: p.categoryId === null ? null : Number(p.categoryId), category_name: p.category?.name ?? null });
const expenseView = (e: any) => ({ id: Number(e.id), description: e.description, category: e.category, amount: e.amount.toFixed(2), spent_at: e.spentAt.toISOString().slice(0, 10), created_at: e.createdAt, updated_at: e.updatedAt });

@Injectable()
export class ApiService {
  constructor(private readonly prisma: PrismaService) {}

  async register(dto: RegisterDto) {
    const email = dto.email.trim().toLowerCase();
    if (await this.prisma.user.findUnique({ where: { email } })) throw new ConflictException('An account with this email already exists.');
    const user = await this.prisma.user.create({ data: { name: dto.name.trim(), email, passwordHash: await hash(dto.password, 12) } });
    return { data: await this.issueToken(user.id, user.name, user.email) };
  }
  async login(dto: LoginDto) {
    const user = await this.prisma.user.findUnique({ where: { email: dto.email.trim().toLowerCase() } });
    if (!user || !(await compare(dto.password, user.passwordHash))) throw new UnauthorizedException('Email or password is incorrect.');
    return { data: await this.issueToken(user.id, user.name, user.email) };
  }
  async logout(tokenHash: string) { await this.prisma.session.deleteMany({ where: { tokenHash } }); return { data: { message: 'Signed out.' } }; }
  me(user: Owner) { return { data: publicUser(user) }; }
  private async issueToken(userId: bigint, name: string, email: string) {
    const token = randomBytes(32).toString('hex');
    const hours = Math.max(1, Math.min(720, Number(process.env.TOKEN_TTL_HOURS ?? 12)));
    const expiresAt = new Date(Date.now() + hours * 3600_000);
    await this.prisma.session.create({ data: { userId, tokenHash: createHash('sha256').update(token).digest('hex'), expiresAt } });
    return { user: { id: Number(userId), name, email }, token, token_type: 'Bearer', expires_at: expiresAt };
  }

  async categories(user: Owner, search = '') {
    const rows = await this.prisma.category.findMany({ where: { userId: user.id, ...(search ? { name: { contains: search } } : {}) }, include: { _count: { select: { products: true } } }, orderBy: { name: 'asc' } });
    return { data: rows.map(categoryView) };
  }
  async category(user: Owner, id: number) {
    const row = await this.prisma.category.findFirst({ where: { id: idOf(id), userId: user.id }, include: { _count: { select: { products: true } } } });
    if (!row) throw new NotFoundException('The requested category was not found.');
    return row;
  }
  async categoryDetail(user: Owner, id: number) { return { data: categoryView(await this.category(user, id)) }; }
  async createCategory(user: Owner, dto: CategoryDto) {
    const name = dto.name.trim();
    if (await this.prisma.category.findFirst({ where: { userId: user.id, name } })) throw new ConflictException('A category with this name already exists.');
    const created = await this.prisma.category.create({ data: { userId: user.id, name, description: dto.description?.trim() || null }, include: { _count: { select: { products: true } } } });
    return { data: categoryView(created) };
  }
  async updateCategory(user: Owner, id: number, dto: CategoryDto) {
    await this.category(user, id);
    const name = dto.name.trim();
    if (await this.prisma.category.findFirst({ where: { userId: user.id, name, id: { not: idOf(id) } } })) throw new ConflictException('A category with this name already exists.');
    await this.prisma.category.update({ where: { id: idOf(id) }, data: { name, description: dto.description?.trim() || null } });
    return { data: categoryView(await this.category(user, id)) };
  }
  async deleteCategory(user: Owner, id: number) {
    const c = await this.category(user, id);
    if (c._count.products > 0) throw new ConflictException(`This category cannot be deleted while ${c._count.products} product(s) are assigned to it.`);
    await this.prisma.category.delete({ where: { id: idOf(id) } });
    return null;
  }

  async products(user: Owner, options: { search?: string; category_id?: string; limit?: number }) {
    const category = options.category_id;
    const rows = await this.prisma.product.findMany({ where: { userId: user.id, isActive: true,
      ...(category === 'none' ? { categoryId: null } : category ? { categoryId: idOf(category) } : {}),
      ...(options.search ? { OR: [{ name: { contains: options.search } }, { sku: { contains: options.search } }] } : {}),
    }, include: { category: { select: { name: true } } }, orderBy: { name: 'asc' }, take: Math.max(1, Math.min(200, options.limit ?? 100)) });
    return { data: rows.map(productView) };
  }
  async product(user: Owner, id: number) {
    const p = await this.prisma.product.findFirst({ where: { id: idOf(id), userId: user.id }, include: { category: { select: { name: true } } } });
    if (!p) throw new NotFoundException('The requested product was not found.');
    return p;
  }
  async productDetail(user: Owner, id: number) { return { data: productView(await this.product(user, id)) }; }
  private async validateCategory(user: Owner, categoryId?: number | null) {
    if (categoryId == null) return null;
    const c = await this.prisma.category.findFirst({ where: { id: idOf(categoryId), userId: user.id }, select: { id: true } });
    if (!c) throw new UnprocessableEntityException('The selected category does not exist for this seller.');
    return c.id;
  }
  async createProduct(user: Owner, dto: ProductDto) {
    const categoryId = await this.validateCategory(user, dto.category_id);
    const p = await this.prisma.product.create({ data: { userId: user.id, name: dto.name.trim(), sku: dto.sku?.trim() || null, description: dto.description?.trim() || null, costPrice: dto.cost_price ?? 0, sellingPrice: dto.selling_price!, quantity: dto.quantity ?? 0, lowStockThreshold: dto.low_stock_threshold ?? 5, categoryId }, include: { category: { select: { name: true } } } });
    return { data: productView(p) };
  }
  async updateProduct(user: Owner, id: number, dto: ProductPatchDto) {
    await this.product(user, id);
    if (!Object.keys(dto).length) throw new UnprocessableEntityException('Provide at least one product field to update.');
    const data: Prisma.ProductUpdateInput = {};
    if (dto.name !== undefined) data.name = dto.name.trim();
    if (dto.sku !== undefined) data.sku = dto.sku?.trim() || null;
    if (dto.description !== undefined) data.description = dto.description?.trim() || null;
    if (dto.cost_price !== undefined) data.costPrice = dto.cost_price;
    if (dto.selling_price !== undefined) data.sellingPrice = dto.selling_price;
    if (dto.quantity !== undefined) data.quantity = dto.quantity;
    if (dto.low_stock_threshold !== undefined) data.lowStockThreshold = dto.low_stock_threshold;
    if (dto.category_id !== undefined) data.category = dto.category_id === null ? { disconnect: true } : { connect: { id: (await this.validateCategory(user, dto.category_id))! } };
    await this.prisma.product.update({ where: { id: idOf(id) }, data });
    return { data: productView(await this.product(user, id)) };
  }
  async deactivateProduct(user: Owner, id: number) { await this.product(user, id); await this.prisma.product.update({ where: { id: idOf(id) }, data: { isActive: false } }); return null; }

  async sales(user: Owner, limit = 100) {
    const rows = await this.prisma.sale.findMany({ where: { userId: user.id }, orderBy: { soldAt: 'desc' }, take: Math.max(1, Math.min(200, limit)) });
    return { data: rows.map(s => ({ id: Number(s.id), payment_method: s.paymentMethod === PaymentMethod.CASH ? 'cash' : 'mobile_money', total_amount: s.totalAmount.toFixed(2), gross_profit: s.grossProfit.toFixed(2), sold_at: s.soldAt })) };
  }
  async sale(user: Owner, id: number) {
    const s = await this.prisma.sale.findFirst({ where: { id: idOf(id), userId: user.id }, include: { items: { orderBy: { id: 'asc' } } } });
    if (!s) throw new NotFoundException('The requested sale was not found.');
    return { data: { id: Number(s.id), payment_method: s.paymentMethod === PaymentMethod.CASH ? 'cash' : 'mobile_money', total_amount: s.totalAmount.toFixed(2), gross_profit: s.grossProfit.toFixed(2), sold_at: s.soldAt, items: s.items.map(i => ({ product_id: Number(i.productId), product_name: i.productName, quantity: i.quantity, unit_price: i.unitPrice.toFixed(2), unit_cost: i.unitCost.toFixed(2), line_total: i.lineTotal.toFixed(2), line_profit: i.lineProfit.toFixed(2) })) } };
  }
  async createSale(user: Owner, dto: SaleDto) {
    if (!dto.items.length || dto.items.length > 100) throw new UnprocessableEntityException('A sale must contain between 1 and 100 items.');
    const requested = new Map<number, number>();
    for (const item of dto.items) requested.set(item.product_id, (requested.get(item.product_id) ?? 0) + item.quantity);
    const result = await this.prisma.$transaction(async tx => {
      const lines: any[] = []; let total = 0; let profit = 0;
      for (const [productId, quantity] of requested) {
        const p = await tx.product.findFirst({ where: { id: idOf(productId), userId: user.id, isActive: true } });
        if (!p) throw new UnprocessableEntityException('A selected product is unavailable.');
        const changed = await tx.product.updateMany({ where: { id: p.id, userId: user.id, isActive: true, quantity: { gte: quantity } }, data: { quantity: { decrement: quantity } } });
        if (changed.count !== 1) throw new ConflictException(`There is not enough stock for product ${p.name}.`);
        const priceCents = cents(p.sellingPrice); const costCents = cents(p.costPrice);
        const lineTotal = priceCents * quantity; const lineProfit = (priceCents - costCents) * quantity;
        if (lineTotal > 999999999999 || total + lineTotal > 999999999999 || Math.abs(profit + lineProfit) > 999999999999) throw new UnprocessableEntityException('Sale totals exceed the supported monetary range.');
        total += lineTotal; profit += lineProfit;
        lines.push({ product: p, quantity, priceCents, costCents, lineTotal, lineProfit });
      }
      const sale = await tx.sale.create({ data: { userId: user.id, paymentMethod: dto.payment_method === 'cash' ? PaymentMethod.CASH : PaymentMethod.MOBILE_MONEY, totalAmount: money(total), grossProfit: money(profit) } });
      for (const line of lines) {
        await tx.saleItem.create({ data: { saleId: sale.id, productId: line.product.id, productName: line.product.name, quantity: line.quantity, unitPrice: money(line.priceCents), unitCost: money(line.costCents), lineTotal: money(line.lineTotal), lineProfit: money(line.lineProfit) } });
        await tx.stockMovement.create({ data: { userId: user.id, productId: line.product.id, saleId: sale.id, quantityDelta: -line.quantity, reason: `Sale #${sale.id}` } });
      }
      return { id: Number(sale.id), payment_method: dto.payment_method, total_amount: money(total), gross_profit: money(profit), items: lines.map(l => ({ product_id: Number(l.product.id), product_name: l.product.name, quantity: l.quantity, unit_price: money(l.priceCents), unit_cost: money(l.costCents), line_total: money(l.lineTotal), line_profit: money(l.lineProfit) })) };
    });
    return { data: result };
  }

  async expenses(user: Owner, limit = 100) { const rows = await this.prisma.expense.findMany({ where: { userId: user.id }, orderBy: [{ spentAt: 'desc' }, { id: 'desc' }], take: Math.max(1, Math.min(200, limit)) }); return { data: rows.map(expenseView) }; }
  async expense(user: Owner, id: number) { const e = await this.prisma.expense.findFirst({ where: { id: idOf(id), userId: user.id } }); if (!e) throw new NotFoundException('The requested record was not found.'); return e; }
  async expenseDetail(user: Owner, id: number) { return { data: expenseView(await this.expense(user, id)) }; }
  async createExpense(user: Owner, dto: ExpenseDto) { const e = await this.prisma.expense.create({ data: { userId: user.id, description: dto.description.trim(), category: dto.category.trim(), amount: dto.amount, spentAt: new Date(`${dto.spent_at ?? new Date().toISOString().slice(0, 10)}T00:00:00.000Z`) } }); return { data: expenseView(e) }; }
  async updateExpense(user: Owner, id: number, dto: ExpensePatchDto) {
    await this.expense(user, id); if (!Object.keys(dto).length) throw new UnprocessableEntityException('Provide at least one expense field to update.');
    const data: Prisma.ExpenseUpdateInput = {};
    if (dto.description !== undefined) data.description = dto.description.trim(); if (dto.category !== undefined) data.category = dto.category.trim(); if (dto.amount !== undefined) data.amount = dto.amount;
    if (dto.spent_at !== undefined) data.spentAt = new Date(`${dto.spent_at.slice(0, 10)}T00:00:00.000Z`);
    return { data: expenseView(await this.prisma.expense.update({ where: { id: idOf(id) }, data })) };
  }
  async deleteExpense(user: Owner, id: number) { await this.expense(user, id); await this.prisma.expense.delete({ where: { id: idOf(id) } }); return null; }

  async adjustStock(user: Owner, dto: StockAdjustmentDto) {
    if (!dto.quantity_delta) throw new UnprocessableEntityException('quantity_delta must be a non-zero integer.');
    return this.prisma.$transaction(async tx => {
      const p = await tx.product.findFirst({ where: { id: idOf(dto.product_id), userId: user.id, isActive: true } });
      if (!p) throw new NotFoundException('The requested product was not found.');
      const next = p.quantity + dto.quantity_delta;
      if (next < 0) throw new ConflictException('An adjustment cannot reduce stock below zero.');
      if (next > 2147483647) throw new UnprocessableEntityException('The resulting stock quantity exceeds the supported range.');
      const update = await tx.product.updateMany({ where: { id: p.id, userId: user.id, quantity: p.quantity }, data: { quantity: next } });
      if (update.count !== 1) throw new ConflictException('Stock changed concurrently; retry the adjustment.');
      await tx.stockMovement.create({ data: { userId: user.id, productId: p.id, quantityDelta: dto.quantity_delta, reason: dto.reason.trim() } });
      return { data: { product_id: dto.product_id, quantity: next, quantity_delta: dto.quantity_delta } };
    });
  }
  async movements(user: Owner, limit = 100) {
    const rows = await this.prisma.stockMovement.findMany({ where: { userId: user.id }, orderBy: [{ createdAt: 'desc' }, { id: 'desc' }], take: Math.max(1, Math.min(200, limit)) });
    return { data: rows.map(m => ({ id: Number(m.id), product_id: Number(m.productId), sale_id: m.saleId === null ? null : Number(m.saleId), quantity_delta: m.quantityDelta, reason: m.reason, created_at: m.createdAt })) };
  }
  async report(user: Owner, from: string, to: string) {
    if (from > to) throw new UnprocessableEntityException('from must be on or before to.');
    const fromDate = new Date(`${from}T00:00:00.000Z`); const until = new Date(`${new Date(to).toISOString().slice(0, 10)}T00:00:00.000Z`); until.setUTCDate(until.getUTCDate() + 1);
    const [sales, expenses, paymentGroups, inventory] = await Promise.all([
      this.prisma.sale.aggregate({ where: { userId: user.id, soldAt: { gte: fromDate, lt: until } }, _count: { id: true }, _sum: { totalAmount: true, grossProfit: true } }),
      this.prisma.expense.aggregate({ where: { userId: user.id, spentAt: { gte: fromDate, lt: until } }, _sum: { amount: true } }),
      this.prisma.sale.groupBy({ by: ['paymentMethod'], where: { userId: user.id, soldAt: { gte: fromDate, lt: until } }, _count: { id: true }, _sum: { totalAmount: true } }),
      this.prisma.product.findMany({ where: { userId: user.id, isActive: true }, select: { quantity: true, costPrice: true, lowStockThreshold: true } }),
    ]);
    const expenseCents = cents(expenses._sum.amount ?? 0); const grossCents = cents(sales._sum.grossProfit ?? 0);
    return { data: { period: { from, to }, sales_count: sales._count.id, revenue: (sales._sum.totalAmount ?? new Prisma.Decimal(0)).toFixed(2), gross_profit: (sales._sum.grossProfit ?? new Prisma.Decimal(0)).toFixed(2), expenses: (expenses._sum.amount ?? new Prisma.Decimal(0)).toFixed(2), net_profit: money(grossCents - expenseCents), payments: paymentGroups.map(p => ({ payment_method: p.paymentMethod === PaymentMethod.CASH ? 'cash' : 'mobile_money', sales_count: p._count.id, revenue: (p._sum.totalAmount ?? new Prisma.Decimal(0)).toFixed(2) })), inventory: { active_products: inventory.length, units_in_stock: inventory.reduce((n, p) => n + p.quantity, 0), stock_cost_value: inventory.reduce((n, p) => n + p.quantity * cents(p.costPrice) / 100, 0).toFixed(2), low_stock_products: inventory.filter(p => p.quantity <= p.lowStockThreshold).length } } };
  }
}
